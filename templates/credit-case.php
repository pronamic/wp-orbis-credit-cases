<?php
/**
 * Credit case template.
 *
 * @package Pronamic\Orbis\CreditCases
 */

global $wpdb;

$credit_case_id = get_query_var( 'orbis_credit_case_id' );

$item = $wpdb->get_row(
	$wpdb->prepare(
		<<<SQL
		SELECT
			credit_case.id AS credit_case_id,
			credit_case.created_at AS credit_case_created_at,
			customer.name AS customer_name,
			customer.post_id AS customer_post_id,
			contact_post.post_title AS contact_name,
			contact_post.ID AS contact_post_id,
			SUM( credit_case_invoice.invoice_amount ) AS credit_case_amount
		FROM
			orbis_credit_cases AS credit_case
				LEFT JOIN
			{$wpdb->prefix}orbis_contacts AS customer
					ON credit_case.customer_id = customer.id
				LEFT JOIN
			$wpdb->posts AS contact_post
					ON credit_case.contact_post_id = contact_post.ID
				LEFT JOIN
			orbis_credit_case_invoices AS credit_case_invoice
					ON credit_case_invoice.credit_case_id = credit_case.id
		WHERE
			credit_case.id = %d
		GROUP BY
			credit_case.id
		LIMIT
			1
		;
		SQL,
		$credit_case_id
	)
);

$credit_case = $item;

$invoices = $wpdb->get_results(
	$wpdb->prepare(
		<<<'SQL'
		SELECT
			*
		FROM
			orbis_credit_case_invoices AS credit_case_invoice
		WHERE
			credit_case_invoice.credit_case_id = %d
		ORDER BY
			credit_case_invoice.invoice_due_date
		;
		SQL,
		$credit_case_id
	)
);

/**
 * Interest
 *
 * -    2019-06-21 - 2019-21-31 » 8%
 * -    2020-01-01 - 2020-06-02 » 8%
 */
$interests = [
	'01-01-2020' => 8.00,
	'01-07-2019' => 8.00,
	'01-01-2019' => 8.00,
	'01-07-2018' => 8.00,
	'01-01-2018' => 8.00,
	'01-07-2017' => 8.00,
	'01-01-2017' => 8.00,
	'01-07-2016' => 8.00,
	'01-01-2016' => 8.05,
	'01-01-2015' => 8.05,
	'01-07-2014' => 8.15,
	'01-01-2014' => 8.25,
	'01-07-2013' => 8.50,
	'01-01-2013' => 7.75,
	'01-07-2012' => 8.00,
	'01-01-2012' => 8.00,
	'01-07-2011' => 8.25,
	'01-07-2009' => 8.00,
	'01-01-2009' => 9.50,
	'01-07-2008' => 11.07,
	'01-01-2008' => 11.20,
	'01-07-2007' => 11.07,
	'01-01-2007' => 10.58,
	'01-07-2006' => 9.83,
	'01-01-2006' => 9.25,
	'01-07-2005' => 9.05,
	'01-01-2005' => 9.09,
	'01-07-2004' => 9.01,
	'01-01-2004' => 9.02,
	'01-07-2003' => 9.10,
	'01-01-2003' => 9.85,
	'01-12-2002' => 10.35,
	'01-01-2002' => 7.00,
	'01-01-2001' => 8.00,
	'01-01-1998' => 6.00,
	'01-07-1996' => 5.00,
	'01-01-1996' => 7.00,
	'01-01-1995' => 8.00,
	'01-01-1994' => 9.00,
	'01-07-1993' => 10.00,
	'01-01-1992' => 12.00,
	'01-07-1990' => 11.00,
	'01-01-1990' => 10.00,
	'01-04-1987' => 8.00,
	'01-01-1983' => 9.00,
	'01-04-1980' => 12.00,
	'01-01-1979' => 10.00,
	'01-04-1976' => 8.00,
	'01-05-1974' => 10.00,
	'01-11-1972' => 8.00,
	'01-03-1971' => 9.00,
	'01-01-1934' => 5.00,
];

$collection_costs = [
	1 => (object) [
		'index'      => 1,
		'max'        => 2500,
		'percentage' => 15,
		'min_costs'  => 40,
	],
	2 => (object) [
		'index'      => 2,
		'max'        => 2500,
		'percentage' => 10,
		'min_costs'  => null,
	],
	3 => (object) [
		'index'      => 3,
		'max'        => 5000,
		'percentage' => 5,
		'min_costs'  => null,
	],
	4 => (object) [
		'index'      => 4,
		'max'        => 190000,
		'percentage' => 1,
		'min_costs'  => null,
	],
	5 => (object) [
		'index'      => 5,
		'max'        => null,
		'percentage' => 0.5,
		'min_costs'  => null,
	],
];

/**
 * Get collection costs.
 *
 * @param float    $amount           Amount.
 * @param object[] $collection_costs Collection costs.
 * @return object[]
 */
function orbis_credit_case_get_collection_costs( $amount, $collection_costs ) {
	$left = $amount;

	foreach ( $collection_costs as $collection_cost ) {
		$amount = $left;

		if ( null !== $collection_cost->max && $amount > $collection_cost->max ) {
			$amount = $collection_cost->max;
		}

		$collection_cost->amount = $amount;
		$collection_cost->costs  = ( $amount / 100 ) * $collection_cost->percentage;

		if ( null !== $collection_cost->min_costs ) {
			$collection_cost->costs = max( $collection_cost->costs, $collection_cost->min_costs );
		}

		$left -= $amount;

		if ( 0 === $left ) {
			return $collection_costs;
		}
	}

	return $collection_costs;
}

$collection_costs = orbis_credit_case_get_collection_costs( $item->credit_case_amount, $collection_costs );

$interest_objects = [];

foreach ( $interests as $date => $percentage ) {
	$interest_objects[ $date ] = (object) [
		'date'       => new \DateTimeImmutable( $date ),
		'percentage' => $percentage,
	]; 
}

$next = null;

foreach ( $interest_objects as $interest_object ) {
	if ( null !== $next ) {
		$next->previous       = $interest_object;
		$next->previous->next = $next;
	}

	$next = $interest_object;
}

foreach ( $interest_objects as $interest_object ) {
	$interest_object->changed = true;

	if ( null !== $interest_object->previous && $interest_object->percentage === $interest_object->previous->percentage ) {
		$interest_object->changed = false;
	}
}

if ( filter_input( INPUT_GET, 'debug_interest', FILTER_VALIDATE_BOOLEAN ) ) {
	echo '<pre>';
	foreach ( $interest_objects as $interest_object ) {
		echo $interest_object->date->format( 'd-m-Y' ), ' - ', $interest_object->percentage, ' - ', $interest_object->changed ? esc_html__( 'Yes', 'orbis-credit-cases' ) : esc_html__( 'No', 'orbis-credit-cases' ), PHP_EOL;
	}
	echo '</pre>';
}

/**
 * Get interest percentage.
 *
 * @param object[]           $interest_objects Interest objects.
 * @param \DateTimeInterface $date             Date.
 * @return object|false
 */
function orbis_credit_case_get_interest_percentage( $interest_objects, $date ) {
	$test = \array_filter(
		$interest_objects,
		function ( $item ) use ( $date ) {
			return $item->date <= $date;
		} 
	);

	return \reset( $test );
}

$today = new \DateTimeImmutable();

$interest_rate_per_year = 8;
$interest_rate_per_day  = $interest_rate_per_year / 365;

$mutations = [];

$previous = null;

foreach ( $invoices as $invoice ) {
	if ( null !== $previous ) {
		$previous->next = $invoice;
	}

	$previous = $invoice;
}

foreach ( $invoices as $invoice ) {
	$invoice->interest_periods = [];

	$invoice_due_date = new \DateTimeImmutable( $invoice->invoice_due_date );

	$first_day_of_period = clone $invoice_due_date;
	$last_day_of_period  = $invoice_due_date->modify( '+1 year' );

	while ( $first_day_of_period < $today ) {
		$start_date = max( $invoice_due_date, $first_day_of_period );
		$end_date   = min( $today, $last_day_of_period );

		$invoice->interest_periods[] = (object) [
			'start_date' => $start_date,
			'end_date'   => $end_date,
		];

		$first_day_of_period = $first_day_of_period->modify( '+1 year' );
		$last_day_of_period  = $last_day_of_period->modify( '+1 year' );
	}

	$amount   = $invoice->invoice_amount;
	$interest = 0;

	foreach ( $invoice->interest_periods as $period ) {
		$difference = $period->start_date->diff( $period->end_date );

		$period->amount   = $amount;
		$period->interest = ( ( $period->amount / 365 ) * $difference->days ) * ( 8 / 100 );
		$period->days     = $difference->days;

		$amount   = $amount + $period->interest;
		$interest = $interest + $period->interest;
	}

	$invoice->interest = $interest;
}

get_header();

?>
<h2>
	<?php

	printf(
		/* translators: %s: Credit case ID. */
		\esc_html__( 'Orbis Credit Case %s', 'orbis-credit-cases' ),
		\esc_html( $credit_case_id )
	);

	?>
</h2>

<table class="table table-borderless table-sm mb-0 w-auto">
	<tbody>
		<tr>
			<th scope="row"><?php \esc_html_e( 'ID', 'orbis-credit-cases' ); ?></th>
			<td><?php echo \esc_html( $item->credit_case_id ); ?></td>
		</tr>
		<tr>
			<th scope="row"><?php \esc_html_e( 'Date', 'orbis-credit-cases' ); ?></th>
			<td>
				<?php echo \esc_html( $item->credit_case_created_at ); ?>
			</td>
		</tr>
		<tr>
			<th scope="row"><?php \esc_html_e( 'Customer', 'orbis-credit-cases' ); ?></th>
			<td>
				<?php echo \esc_html( $item->customer_name ); ?>
			</td>
		</tr>
		<tr>
			<th scope="row"><?php \esc_html_e( 'Contact', 'orbis-credit-cases' ); ?></th>
			<td>
				<?php echo \esc_html( $item->contact_name ); ?>
			</td>
		</tr>
		<tr>
			<th scope="row"><?php \esc_html_e( 'Email', 'orbis-credit-cases' ); ?></th>
			<td>
				<?php

				$email_addresses = \array_merge(
					(array) \get_post_meta( $item->customer_post_id, '_orbis_contact_email', false ),
					(array) \get_post_meta( $item->customer_post_id, '_orbis_invoice_email', true ),
					(array) \get_post_meta( $item->contact_post_id, '_orbis_contact_email', false )
				);

				$email_addresses = \array_filter( $email_addresses );
				$email_addresses = \array_unique( $email_addresses );

				if ( \count( $email_addresses ) > 0 ) {
					echo '<ul>';

					foreach ( $email_addresses as $email_address ) {
						echo '<li>';

						printf(
							'<a href="%s">%s</a>',
							\esc_attr( 'mailto:' . $email_address ),
							\esc_html( $email_address )
						);

						echo '</li>';
					}

					echo '</ul>';
				}

				?>
			</td>
		</tr>
	</tbody>
</table>

<h3><?php \esc_html_e( 'Invoices', 'orbis-credit-cases' ); ?></h3>

<table class="table table-striped">
	<thead>
		<tr>
			<th scope="col"><?php esc_html_e( 'ID', 'orbis-credit-cases' ); ?></th>
			<th scope="col"><?php esc_html_e( 'Invoice Number', 'orbis-credit-cases' ); ?></th>
			<th scope="col"><?php esc_html_e( 'Invoice Date', 'orbis-credit-cases' ); ?></th>
			<th scope="col"><?php esc_html_e( 'Invoice Due Date', 'orbis-credit-cases' ); ?></th>
			<th scope="col"><?php esc_html_e( 'Amount', 'orbis-credit-cases' ); ?></th>
		</tr>
	</thead>

	<tfoot>
		<tr>
			<th scope="row" colspan="4" class="text-right"><?php esc_html_e( 'Total', 'orbis-credit-cases' ); ?></th>
			<td><?php echo \esc_html( number_format_i18n( array_sum( wp_list_pluck( $invoices, 'invoice_amount' ) ), 2 ) ); ?></td>
		</tr>
	</tfoot>

	<tbody>
		
		<?php foreach ( $invoices as $invoice ) : ?>

			<tr>
				<td>
					<?php echo \esc_html( $invoice->id ); ?>
				</td>
				<td>
					<?php echo \esc_html( $invoice->invoice_number ); ?>
				</td>
				<td>
					<?php echo \esc_html( $invoice->invoice_date ); ?>
				</td>
				<td>
					<?php echo \esc_html( $invoice->invoice_due_date ); ?>
				</td>
				<td>
					<?php echo \esc_html( number_format_i18n( $invoice->invoice_amount, 2 ) ); ?>
				</td>
			</tr>

		<?php endforeach; ?>

	</tbody>
</table>

<h3><?php \esc_html_e( 'Collection Costs', 'orbis-credit-cases' ); ?></h3>

<p>
	<?php \esc_html_e( 'For invoices dated after 1 July 2012.', 'orbis-credit-cases' ); ?>
</p>

<?php

/**
 * - 15% over de eerste €2500,00
 * - 10% over de volgende €2500,00
 * - 5% over de resterende €3392,84
 */

$total_collection_costs = \array_sum( \wp_list_pluck( $collection_costs, 'costs' ) );

?>

<table class="table table-striped">
	<thead>
		<tr>
			<th scope="col"><?php \esc_html_e( 'Description', 'orbis-credit-cases' ); ?></th>
			<th scope="col"><?php \esc_html_e( 'Collection Costs', 'orbis-credit-cases' ); ?></th>
		</tr>
	</thead>

	<tfoot>
		<tr>
			<th scope="row"><?php esc_html_e( 'Total', 'orbis-credit-cases' ); ?></th>
			<td><?php echo \esc_html( number_format_i18n( $total_collection_costs, 2 ) ); ?></td>
		</tr>
	</tfoot>

	<tbody>

		<?php foreach ( $collection_costs as $collection_cost ) : ?>

			<tr>
				<td>
					<?php 

					if ( 1 === $collection_cost->index && $collection_cost->amount === $collection_cost->max ) {
						printf( 
							/* translators: 1: Percentage, 2: Amount. */
							\esc_html__( '%1$s on the first %2$s', 'orbis-credit-cases' ),
							\esc_html( $collection_cost->percentage . '%' ),
							\esc_html( number_format_i18n( $collection_cost->amount, 2 ) )
						);
					} elseif ( 1 === $collection_cost->index && $collection_cost->amount < $collection_cost->max ) {
						printf(
							/* translators: 1: Percentage, 2: Amount. */
							\esc_html__( '%1$s on %2$s', 'orbis-credit-cases' ),
							\esc_html( $collection_cost->percentage . '%' ),
							\esc_html( number_format_i18n( $collection_cost->amount, 2 ) )
						);
					} elseif ( $collection_cost->amount === $collection_cost->max ) {
						printf( 
							/* translators: 1: Percentage, 2: Amount. */
							\esc_html__( '%1$s on the next %2$s', 'orbis-credit-cases' ),
							\esc_html( $collection_cost->percentage . '%' ),
							\esc_html( number_format_i18n( $collection_cost->amount, 2 ) )
						);
					} elseif ( $collection_cost->amount < $collection_cost->max ) {
						printf(
							/* translators: 1: Percentage, 2: Amount. */
							\esc_html__( '%1$s on the remaining %2$s', 'orbis-credit-cases' ),
							\esc_html( $collection_cost->percentage . '%' ),
							\esc_html( number_format_i18n( $collection_cost->amount, 2 ) )
						);
					} else {
						printf(
							/* translators: 1: Percentage, 2: Amount. */
							\esc_html__( '%1$s on the remaining %2$s', 'orbis-credit-cases' ),
							\esc_html( $collection_cost->percentage . '%' ),
							\esc_html( number_format_i18n( $collection_cost->amount, 2 ) )
						);
					}

					?>
				</td>
				<td>
					<?php echo esc_html( number_format_i18n( $collection_cost->costs, 2 ) ); ?>
				</td>
			</tr>

		<?php endforeach; ?>

	</tbody>
</table>

<h3><?php \esc_html_e( 'Interest', 'orbis-credit-cases' ); ?></h3>

<?php 

$n = 1;

$rows = [];

$first_invoice = \reset( $invoices );

$first_date = new \DateTimeImmutable( $first_invoice->invoice_due_date );

$last_date = new \DateTimeImmutable();

$today = new \DateTimeImmutable();

$rente_dagen = array_filter(
	$interest_objects,
	function ( $item ) use ( $first_date, $last_date ) {
		return $item->date >= $first_date && $item->date < $last_date;
	} 
);

foreach ( $rente_dagen as $item ) {
	$key = $item->date->format( 'Y-m-d' );

	if ( ! array_key_exists( $key, $rows ) ) {
		$rows[ $key ] = (object) [
			'date' => $item->date,
		];
	}

	$rows[ $key ]->new_rate = $item;
}

foreach ( $invoices as $invoice ) {
	$date = new \DateTimeImmutable( $invoice->invoice_due_date );

	$key = $date->format( 'Y-m-d' );

	if ( ! array_key_exists( $key, $rows ) ) {
		$rows[ $key ] = (object) [
			'date' => $date,
		];
	}

	$rows[ $key ]->invoice = $invoice;
}

$period = new \DatePeriod( $first_date, new DateInterval( 'P1Y' ), $last_date, \DatePeriod::EXCLUDE_START_DATE );

foreach ( $period as $date ) {
	$key = $date->format( 'Y-m-d' );

	if ( ! array_key_exists( $key, $rows ) ) {
		$rows[ $key ] = (object) [
			'date' => $date,
		];
	}

	$rows[ $key ]->new_period = true;
}

usort(
	$rows,
	function ( $a, $b ) {
		if ( $a->date == $b->date ) {
			return 0;
		}

		return ( $a->date < $b->date ) ? -1 : 1;
	} 
);

$previous = null;

foreach ( $rows as $item ) {
	if ( null !== $previous ) {
		$previous->next = $item;
	}

	$previous = $item;
}

foreach ( $rows as $item ) {
	$end_date = $last_date;

	if ( null !== $item->next ) {
		$end_date = $item->next->date;
	}

	$item->start_date = $item->date;
	$item->end_date   = $end_date;
}

$amount   = 0;
$interest = 0;
$rollup   = 0;

foreach ( $rows as $item ) {
	if ( $item->new_period || $item->invoice ) {
		$amount = $amount + $interest;

		$interest = 0;
	}

	if ( $item->invoice ) {
		$amount = $amount + $item->invoice->invoice_amount;
		$rollup = $rollup + $item->invoice->invoice_amount;
	}

	$first_day_of_year = $item->start_date->modify( 'midnight first day of january this year' );
	$last_day_of_year  = $item->start_date->modify( 'midnight last day of december this year' );

	$item->total_days = $last_day_of_year->format( 'z' ) + 1;

	$difference = $item->end_date->diff( $item->start_date );

	$item->days = $difference->days;

	$interest_object = \orbis_credit_case_get_interest_percentage( $interest_objects, $item->start_date );

	$period_amount = ( $amount / $item->total_days ) * $item->days;

	$item->amount   = $amount;
	$item->interest = ( $period_amount / 100 ) * $interest_object->percentage;

	$rollup = $rollup + $item->interest;

	$item->rollup = $rollup;

	$interest += $item->interest;
}

$total = $amount + $interest;

$total_interest = array_sum( \wp_list_pluck( $rows, 'interest' ) );

?>

<table class="table table-striped">
	<thead>
		<tr>
			<th scope="col" colspan="2"><?php esc_html_e( 'Period', 'orbis-credit-cases' ); ?></th>
			<th scope="col"><?php esc_html_e( 'Days', 'orbis-credit-cases' ); ?></th>
			<th scope="col" colspan="2"><?php esc_html_e( 'On Amount', 'orbis-credit-cases' ); ?></th>
			<th scope="col"><?php esc_html_e( '%', 'orbis-credit-cases' ); ?></th>
			<th scope="col" colspan="2"><?php esc_html_e( 'Interest', 'orbis-credit-cases' ); ?></th>
			<th scope="col" colspan="2"><?php esc_html_e( 'Amount', 'orbis-credit-cases' ); ?></th>
		</tr>
	</thead>

	<tfoot>
		<tr>
			<th scope="row" colspan="6" class="text-right"><?php esc_html_e( 'Totals', 'orbis-credit-cases' ); ?></th>
			<th scope="row">€</th>
			<td><?php echo esc_html( \number_format_i18n( $total_interest, 2 ) ); ?></td>
			<th scope="row">€</th>
			<td><?php echo esc_html( \number_format_i18n( $total, 2 ) ); ?></td>
		</tr>
	</tfoot>

	<tbody>

		<?php foreach ( $rows as $item ) : ?>

			<?php if ( $item->invoice ) : ?>

				<tr>
					<td><?php echo \esc_html_x( 'M', 'mutation', 'orbis-credit-cases' ); ?></td>
					<td>
						<?php echo \esc_html( $item->date->format( 'd-m-Y' ) ); ?>
					</td>
					<td></td>
					<td></td>
					<td></td>
					<td></td>
					<td>€</td>
					<td>
						<?php

						\printf(
							'%s%s',
							\esc_html( $item->invoice->invoice_amount < 0 ? '-' : '+' ),
							\esc_html( \number_format_i18n( $item->invoice->invoice_amount, 2 ) )
						);
						
						?>
					</td>
					<td>€</td>
					<td>
						<?php echo \esc_html( \number_format_i18n( $item->amount, 2 ) ); ?>
					</td>
				</tr>

			<?php endif; ?>

			<tr>
				<td>
					<?php echo \esc_html( $n++ ); ?>
				</td>
				<td>
					<?php echo \esc_html( $item->start_date->format( 'd-m-Y' ) ); ?>
					-
					<?php echo \esc_html( $item->end_date->format( 'd-m-Y' ) ); ?>
				</td>
				<td>
					<?php 

					\printf(
						'%s / %s',
						\esc_html( $item->days ),
						\esc_html( $item->total_days )
					);

					?>
				</td>
				<td>€</td>
				<td>
					<?php echo \esc_html( number_format_i18n( $item->amount, 2 ) ); ?>
				</td>
				<td>
					<?php 

					\printf(
						'%s %%',
						\esc_html( number_format_i18n( $interest_object->percentage, 2 ) )
					);

					?>
				</td>
				<td>€</td>
				<td>
					<?php echo \esc_html( number_format_i18n( $item->interest, 2 ) ); ?>
				</td>
				<td>€</td>
				<td>
					<?php echo \esc_html( \number_format_i18n( $item->rollup, 2 ) ); ?>
				</td>
			</tr>

		<?php endforeach; ?>

	</tbody>
</table>

<div class="card mb-4">
	<div class="card-header">
		<?php \esc_html_e( 'Reminder of outstanding invoices', 'orbis-credit-cases' ); ?>
	</div>

	<div class="card-body">
		<table>
			<tr>
				<th scope="row" align="left" style="text-align: left;"><?php \esc_html_e( 'Date', 'orbis-credit-cases' ); ?></th>
				<td>
				<?php

				$credit_case_date = new \DateTimeImmutable( $credit_case->credit_case_created_at );

				echo \esc_html( $credit_case_date->format( 'd-m-Y' ) );

				?>
				</td>
			</tr>
			<tr>
				<th scope="row" align="left" style="text-align: left;"><?php \esc_html_e( 'Reference', 'orbis-credit-cases' ); ?></th>
				<td>
				<?php 

				$twinfield_customer_id = get_post_meta( $credit_case->customer_post_id, '_twinfield_customer_id', true );

				echo \esc_html( $twinfield_customer_id );
				echo ' ';
				echo \esc_html( $credit_case->credit_case_id );

				?>
				</td>
			</tr>
			<tr>
				<th scope="row" align="left" style="text-align: left;"><?php \esc_html_e( 'Subject', 'orbis-credit-cases' ); ?></th>
				<td>
				<?php

				\printf(
					/* translators: %s: Invoice numbers. */
					\esc_html__( 'Outstanding Pronamic invoices (%s)', 'orbis-credit-cases' ),
					\esc_html( \implode( ', ', \wp_list_pluck( $invoices, 'invoice_number' ) ) )
				);

				?>
				</td>
			</tr>
		</table>
		<br>
		<?php
		/* translators: The % is a placeholder for the name of the recipient, to be filled in manually. */
		\esc_html_e( 'Hi %,', 'orbis-credit-cases' );
		?>
		<br>
		<br>
		<?php \esc_html_e( 'How are things with you? Are you managing to keep your head above water despite the coronavirus crisis? We are starting to feel the impact of the coronavirus crisis more and more.', 'orbis-credit-cases' ); ?><br>
		<br>
		<?php \esc_html_e( 'In any case, we found some time for administrative work. While doing so, we noticed a number of outstanding items. Is it correct that the following invoices have not been paid yet?', 'orbis-credit-cases' ); ?><br>
		<br>
		<table width="100%">
			<thead>
				<tr>
					<th scope="scope" align="left" style="text-align: left;"><?php \esc_html_e( 'Invoice Number', 'orbis-credit-cases' ); ?></th>
					<th scope="scope" align="left" style="text-align: left;"><?php \esc_html_e( 'Invoice Date', 'orbis-credit-cases' ); ?></th>
					<th scope="scope" align="left" style="text-align: left;"><?php \esc_html_e( 'Invoice Due Date', 'orbis-credit-cases' ); ?></th>
					<th scope="scope" align="left" style="text-align: left;" colspan="2"><?php \esc_html_e( 'Amount', 'orbis-credit-cases' ); ?></th>
				</tr>
			</thead>

			<tfoot>
				<tr>
					<th colspan="3" scope="row" align="left" style="text-align: left;"><?php \esc_html_e( 'Total due', 'orbis-credit-cases' ); ?></th>
					<td style="border-top: 1px solid #000;">€</td>
					<td style="border-top: 1px solid #000; text-align: right;" align="right" ><?php echo \esc_html( number_format_i18n( array_sum( wp_list_pluck( $invoices, 'invoice_amount' ) ), 2 ) ); ?></td>
				</tr>
			</tfoot>

			<tbody>
				<?php foreach ( $invoices as $invoice ) : ?>
					<tr>
						<?php

						$invoice_date     = new \DateTimeImmutable( $invoice->invoice_date );
						$invoice_due_date = new \DateTimeImmutable( $invoice->invoice_due_date );

						?>
						<td>
							<?php echo \esc_html( $invoice->invoice_number ); ?>
						</td>
						<td>
							<?php echo \esc_html( $invoice_date->format( 'd-m-Y' ) ); ?>
						</td>
						<td>
							<?php echo \esc_html( $invoice_due_date->format( 'd-m-Y' ) ); ?>
						</td>
						<td>€</td>
						<td align="right" style="text-align: right;">
							<?php echo \esc_html( number_format_i18n( $invoice->invoice_amount, 2 ) ); ?>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<br>
		<?php \esc_html_e( 'Could you please look into this and, if necessary, arrange the payment? Thanks in advance, we look forward to hearing from you!', 'orbis-credit-cases' ); ?><br>
		<br>
		<?php \esc_html_e( 'Kind regards,', 'orbis-credit-cases' ); ?><br>
		<br>
		Remco Tolsma<br>
		Pronamic
	</div>
</div>

<div class="card mb-4">
	<div class="card-header">
		<?php \esc_html_e( 'Final reminder / free-of-charge demand for payment', 'orbis-credit-cases' ); ?>
	</div>

	<div class="card-body">
		<table>
			<tr>
				<th scope="row" align="left" style="text-align: left;"><?php \esc_html_e( 'Date', 'orbis-credit-cases' ); ?></th>
				<td>
				<?php

				$credit_case_date = new \DateTimeImmutable( $credit_case->credit_case_created_at );

				echo \esc_html( $credit_case_date->format( 'd-m-Y' ) );

				?>
				</td>
			</tr>
			<tr>
				<th scope="row" align="left" style="text-align: left;"><?php \esc_html_e( 'Reference', 'orbis-credit-cases' ); ?></th>
				<td>
				<?php 

				$twinfield_customer_id = get_post_meta( $credit_case->customer_post_id, '_twinfield_customer_id', true );

				echo \esc_html( $twinfield_customer_id );
				echo ' ';
				echo \esc_html( $credit_case->credit_case_id );
				echo ' 0';

				?>
				</td>
			</tr>
			<tr>
				<th scope="row" align="left" style="text-align: left;"><?php \esc_html_e( 'Subject', 'orbis-credit-cases' ); ?></th>
				<td><?php \esc_html_e( 'Final reminder / free-of-charge demand for payment', 'orbis-credit-cases' ); ?></td>
			</tr>
		</table>
		<br>
		<?php
		/* translators: The % is a placeholder for the name of the recipient, to be filled in manually. */
		\esc_html_e( 'Dear Mr. %,', 'orbis-credit-cases' );
		?>
		<br>
		<br>
		<?php \esc_html_e( 'Our records show that you have not yet paid the claim below. You are currently in default of payment.', 'orbis-credit-cases' ); ?><br>
		<br>
		<?php \esc_html_e( 'This message may have crossed your payment. In that case, please accept our apologies and disregard this message. If you have not paid yet, we hereby give you the opportunity to meet your obligation.', 'orbis-credit-cases' ); ?><br>
		<br>
		<?php

		\printf(
			/* translators: 1: IBAN, 2: Account holder name. */
			\esc_html__( 'We give you another 14 days to pay the amount due to bank account %1$s in the name of %2$s. The period of 14 days starts on the day after delivery of this final reminder. The specification of the claim is as follows:', 'orbis-credit-cases' ),
			'NL56RABO0108634779',
			'Pronamic'
		);

		?>
		<br>
		<br>
		<table width="100%">
			<thead>
				<tr>
					<th scope="scope" align="left" style="text-align: left;"><?php \esc_html_e( 'Invoice Number', 'orbis-credit-cases' ); ?></th>
					<th scope="scope" align="left" style="text-align: left;"><?php \esc_html_e( 'Invoice Date', 'orbis-credit-cases' ); ?></th>
					<th scope="scope" align="left" style="text-align: left;"><?php \esc_html_e( 'Invoice Due Date', 'orbis-credit-cases' ); ?></th>
					<th scope="scope" align="left" style="text-align: left;" colspan="2"><?php \esc_html_e( 'Amount', 'orbis-credit-cases' ); ?></th>
				</tr>
			</thead>

			<tfoot>
				<tr>
					<th colspan="3" scope="row" align="left" style="text-align: left;"><?php \esc_html_e( 'Total due', 'orbis-credit-cases' ); ?></th>
					<td style="border-top: 1px solid #000;">€</td>
					<td style="border-top: 1px solid #000; text-align: right;" align="right" ><?php echo \esc_html( number_format_i18n( array_sum( wp_list_pluck( $invoices, 'invoice_amount' ) ), 2 ) ); ?></td>
				</tr>
			</tfoot>

			<tbody>
				<?php foreach ( $invoices as $invoice ) : ?>
					<tr>
						<?php

						$invoice_date     = new \DateTimeImmutable( $invoice->invoice_date );
						$invoice_due_date = new \DateTimeImmutable( $invoice->invoice_due_date );

						?>
						<td>
							<?php echo \esc_html( $invoice->invoice_number ); ?>
						</td>
						<td>
							<?php echo \esc_html( $invoice_date->format( 'd-m-Y' ) ); ?>
						</td>
						<td>
							<?php echo \esc_html( $invoice_due_date->format( 'd-m-Y' ) ); ?>
						</td>
						<td>€</td>
						<td align="right" style="text-align: right;">
							<?php echo \esc_html( number_format_i18n( $invoice->invoice_amount, 2 ) ); ?>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<br>
		<?php

		\printf(
			/* translators: %s: Collection costs amount. */
			\esc_html__( 'After the aforementioned 14 days, the claim will be handed over for collection and we will claim compensation of costs. In addition to the principal sum mentioned above, you will then owe collection costs. The statutory collection costs involved amount to %s.', 'orbis-credit-cases' ),
			'€&nbsp;' . \esc_html( number_format_i18n( $total_collection_costs, 2 ) ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Amount is escaped.
		);

		?>
		<br>
		<br>
		<?php \esc_html_e( 'We trust that you will pay in time, so that collection measures will not be necessary.', 'orbis-credit-cases' ); ?><br>
		<br>
		<?php \esc_html_e( 'Kind regards,', 'orbis-credit-cases' ); ?><br>
		<br>
		<br>
		Pronamic
	</div>
</div>

<?php

get_footer();
