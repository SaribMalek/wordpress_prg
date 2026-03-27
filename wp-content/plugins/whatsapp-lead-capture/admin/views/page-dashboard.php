<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>

<div class="wlc-admin-wrap">

	<!-- Header -->
	<header class="wlc-admin-header">
		<div class="wlc-header-brand">
			<div class="wlc-header-icon">
				<svg viewBox="0 0 24 24" fill="white" width="32" height="32">
					<path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347z"/>
					<path d="M12 0C5.373 0 0 5.373 0 12c0 2.11.547 4.1 1.508 5.832L.057 23.25a.75.75 0 00.916.915l5.415-1.45A11.934 11.934 0 0012 24c6.627 0 12-5.373 12-12S18.627 0 12 0zm0 21.75a9.73 9.73 0 01-4.97-1.365l-.356-.213-3.668.982.993-3.617-.232-.373A9.692 9.692 0 012.25 12C2.25 6.615 6.615 2.25 12 2.25S21.75 6.615 21.75 12 17.385 21.75 12 21.75z"/>
				</svg>
			</div>
			<div>
				<h1><?php esc_html_e( 'WhatsApp Lead Capture', 'whatsapp-lead-capture' ); ?></h1>
				<p><?php esc_html_e( 'Your WhatsApp leads CRM', 'whatsapp-lead-capture' ); ?></p>
			</div>
		</div>
		<nav class="wlc-header-nav">
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=wlc-dashboard' ) ); ?>" class="wlc-nav-link is-active"><?php esc_html_e( 'Dashboard', 'whatsapp-lead-capture' ); ?></a>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=wlc-leads' ) ); ?>" class="wlc-nav-link"><?php esc_html_e( 'All Leads', 'whatsapp-lead-capture' ); ?></a>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=wlc-settings' ) ); ?>" class="wlc-nav-link"><?php esc_html_e( 'Settings', 'whatsapp-lead-capture' ); ?></a>
		</nav>
	</header>

	<!-- Stats Row -->
	<div class="wlc-stats-row">
		<div class="wlc-stat-card wlc-stat-card--total">
			<div class="wlc-stat-icon">📋</div>
			<div>
				<strong><?php echo esc_html( number_format_i18n( $stats['total'] ) ); ?></strong>
				<span><?php esc_html_e( 'Total Leads', 'whatsapp-lead-capture' ); ?></span>
			</div>
		</div>
		<div class="wlc-stat-card wlc-stat-card--today">
			<div class="wlc-stat-icon">🔥</div>
			<div>
				<strong><?php echo esc_html( number_format_i18n( $stats['today'] ) ); ?></strong>
				<span><?php esc_html_e( 'Leads Today', 'whatsapp-lead-capture' ); ?></span>
			</div>
		</div>
		<div class="wlc-stat-card wlc-stat-card--new">
			<div class="wlc-stat-icon">🟢</div>
			<div>
				<strong><?php echo esc_html( number_format_i18n( $stats['new'] ) ); ?></strong>
				<span><?php esc_html_e( 'New (Unread)', 'whatsapp-lead-capture' ); ?></span>
			</div>
		</div>
		<div class="wlc-stat-card wlc-stat-card--replied">
			<div class="wlc-stat-icon">✅</div>
			<div>
				<strong><?php echo esc_html( number_format_i18n( $stats['replied'] ) ); ?></strong>
				<span><?php esc_html_e( 'Replied', 'whatsapp-lead-capture' ); ?></span>
			</div>
		</div>
	</div>

	<div class="wlc-stats-row wlc-stats-row--analytics">
		<div class="wlc-stat-card wlc-stat-card--analytics">
			<div class="wlc-stat-icon">👆</div>
			<div>
				<strong><?php echo esc_html( number_format_i18n( $analytics['button_clicks'] ) ); ?></strong>
				<span><?php esc_html_e( 'Button Clicks', 'whatsapp-lead-capture' ); ?></span>
			</div>
		</div>
		<div class="wlc-stat-card wlc-stat-card--analytics">
			<div class="wlc-stat-icon">💬</div>
			<div>
				<strong><?php echo esc_html( number_format_i18n( $analytics['popup_opens'] ) ); ?></strong>
				<span><?php esc_html_e( 'Popup Opens', 'whatsapp-lead-capture' ); ?></span>
			</div>
		</div>
		<div class="wlc-stat-card wlc-stat-card--analytics">
			<div class="wlc-stat-icon">🧾</div>
			<div>
				<strong><?php echo esc_html( number_format_i18n( $analytics['whatsapp_redirects'] ) ); ?></strong>
				<span><?php esc_html_e( 'WhatsApp Redirects', 'whatsapp-lead-capture' ); ?></span>
			</div>
		</div>
		<div class="wlc-stat-card wlc-stat-card--analytics">
			<div class="wlc-stat-icon">📈</div>
			<div>
				<strong><?php echo esc_html( $analytics['conversion_rate'] ); ?>%</strong>
				<span><?php esc_html_e( 'Lead Conversion Rate', 'whatsapp-lead-capture' ); ?></span>
			</div>
		</div>
	</div>

	<div class="wlc-dash-grid">

		<!-- Mini chart: last 7 days -->
		<div class="wlc-card wlc-chart-card">
			<div class="wlc-card-head">
				<h2><?php esc_html_e( 'Leads — Last 7 Days', 'whatsapp-lead-capture' ); ?></h2>
			</div>
			<div class="wlc-bar-chart">
				<?php
				$max = max( 1, max( $weekly ) );
				foreach ( $weekly as $date => $count ) :
					$pct   = round( ( $count / $max ) * 100 );
					$label = date_i18n( 'D', strtotime( $date ) );
				?>
				<div class="wlc-bar-col">
					<span class="wlc-bar-val"><?php echo esc_html( $count ); ?></span>
					<div class="wlc-bar-track">
						<div class="wlc-bar-fill" style="height:<?php echo esc_attr( $pct ); ?>%"></div>
					</div>
					<span class="wlc-bar-label"><?php echo esc_html( $label ); ?></span>
				</div>
				<?php endforeach; ?>
			</div>
		</div>

		<!-- Quick actions -->
		<div class="wlc-card wlc-quick-card">
			<div class="wlc-card-head">
				<h2><?php esc_html_e( 'Quick Actions', 'whatsapp-lead-capture' ); ?></h2>
			</div>
			<div class="wlc-quick-actions">
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=wlc-leads' ) ); ?>" class="wlc-quick-btn">
					<span>👥</span><?php esc_html_e( 'View All Leads', 'whatsapp-lead-capture' ); ?>
				</a>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=wlc-leads&status=new' ) ); ?>" class="wlc-quick-btn">
					<span>🟢</span><?php esc_html_e( 'New Leads', 'whatsapp-lead-capture' ); ?>
				</a>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=wlc-settings' ) ); ?>" class="wlc-quick-btn">
					<span>⚙️</span><?php esc_html_e( 'Configure Plugin', 'whatsapp-lead-capture' ); ?>
				</a>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:contents;">
					<input type="hidden" name="action" value="wlc_export_csv">
					<?php wp_nonce_field( 'wlc_export_csv' ); ?>
					<button type="submit" class="wlc-quick-btn">
						<span>📥</span><?php esc_html_e( 'Export CSV', 'whatsapp-lead-capture' ); ?>
					</button>
				</form>
			</div>
		</div>

	</div>

	<!-- Recent Leads -->
	<div class="wlc-card">
		<div class="wlc-card-head">
			<h2><?php esc_html_e( 'Recent Leads', 'whatsapp-lead-capture' ); ?></h2>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=wlc-leads' ) ); ?>" class="wlc-link"><?php esc_html_e( 'View all →', 'whatsapp-lead-capture' ); ?></a>
		</div>
		<?php if ( empty( $recent['rows'] ) ) : ?>
			<div class="wlc-empty-state">
				<p>🤳 <?php esc_html_e( 'No leads yet. Add the WhatsApp number in Settings to get started.', 'whatsapp-lead-capture' ); ?></p>
			</div>
		<?php else : ?>
		<div class="wlc-table-wrap">
			<table class="wlc-table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Name / Phone', 'whatsapp-lead-capture' ); ?></th>
						<th><?php esc_html_e( 'Message', 'whatsapp-lead-capture' ); ?></th>
						<th><?php esc_html_e( 'Device', 'whatsapp-lead-capture' ); ?></th>
						<th><?php esc_html_e( 'Status', 'whatsapp-lead-capture' ); ?></th>
						<th><?php esc_html_e( 'Date', 'whatsapp-lead-capture' ); ?></th>
					</tr>
				</thead>
				<tbody>
				<?php foreach ( $recent['rows'] as $lead ) : ?>
					<tr>
						<td>
							<strong><?php echo esc_html( $lead->name ?: '—' ); ?></strong><br>
							<a href="https://wa.me/<?php echo esc_attr( preg_replace( '/[^\d]/', '', $lead->phone ) ); ?>" target="_blank" class="wlc-phone-link">
								<?php echo esc_html( $lead->phone ); ?>
							</a>
						</td>
						<td><span class="wlc-truncate"><?php echo esc_html( wp_trim_words( $lead->message, 10 ) ); ?></span></td>
						<td><?php echo 'mobile' === $lead->device ? '📱' : '🖥️'; ?> <?php echo esc_html( ucfirst( $lead->device ) ); ?></td>
						<td><?php echo wlc_status_badge( $lead->status ); ?></td>
						<td><?php echo esc_html( date_i18n( 'M j, H:i', strtotime( $lead->created_at ) ) ); ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php endif; ?>
	</div>

</div><!-- .wlc-admin-wrap -->

<?php
function wlc_status_badge( $status ) {
	$map = array(
		'new'        => array( 'label' => 'New',        'class' => 'wlc-badge--new' ),
		'contacted'  => array( 'label' => 'Contacted',  'class' => 'wlc-badge--contacted' ),
		'replied'    => array( 'label' => 'Replied',    'class' => 'wlc-badge--replied' ),
		'closed'     => array( 'label' => 'Closed',     'class' => 'wlc-badge--closed' ),
	);
	$info = isset( $map[ $status ] ) ? $map[ $status ] : array( 'label' => ucfirst( $status ), 'class' => '' );
	return '<span class="wlc-status-badge ' . esc_attr( $info['class'] ) . '">' . esc_html( $info['label'] ) . '</span>';
}
