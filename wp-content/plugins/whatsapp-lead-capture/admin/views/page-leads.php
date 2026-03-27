<?php if ( ! defined( 'ABSPATH' ) ) exit;
if ( ! function_exists( 'wlc_status_badge' ) ) {
	function wlc_status_badge( $status ) {
		$map = array(
			'new'       => array( 'label' => 'New',       'class' => 'wlc-badge--new' ),
			'contacted' => array( 'label' => 'Contacted', 'class' => 'wlc-badge--contacted' ),
			'replied'   => array( 'label' => 'Replied',   'class' => 'wlc-badge--replied' ),
			'closed'    => array( 'label' => 'Closed',    'class' => 'wlc-badge--closed' ),
		);
		$info = isset( $map[ $status ] ) ? $map[ $status ] : array( 'label' => ucfirst( $status ), 'class' => '' );
		return '<span class="wlc-status-badge ' . esc_attr( $info['class'] ) . '">' . esc_html( $info['label'] ) . '</span>';
	}
}
$current_status = isset( $_GET['status'] ) ? sanitize_key( $_GET['status'] ) : '';
$current_search = isset( $_GET['s'] )      ? sanitize_text_field( $_GET['s'] ) : '';
?>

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
				<h1><?php esc_html_e( 'All Leads', 'whatsapp-lead-capture' ); ?></h1>
				<p><?php printf( esc_html__( '%s total leads', 'whatsapp-lead-capture' ), '<strong>' . esc_html( number_format_i18n( $result['total'] ) ) . '</strong>' ); ?></p>
			</div>
		</div>
		<nav class="wlc-header-nav">
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=wlc-dashboard' ) ); ?>" class="wlc-nav-link"><?php esc_html_e( 'Dashboard', 'whatsapp-lead-capture' ); ?></a>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=wlc-leads' ) ); ?>"    class="wlc-nav-link is-active"><?php esc_html_e( 'All Leads', 'whatsapp-lead-capture' ); ?></a>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=wlc-settings' ) ); ?>" class="wlc-nav-link"><?php esc_html_e( 'Settings', 'whatsapp-lead-capture' ); ?></a>
		</nav>
	</header>

	<div class="wlc-card">

		<!-- Toolbar -->
		<div class="wlc-leads-toolbar">

			<!-- Status filter tabs -->
			<div class="wlc-filter-tabs">
				<?php
				$filters = array(
					''          => __( 'All', 'whatsapp-lead-capture' ),
					'new'       => __( 'New', 'whatsapp-lead-capture' ),
					'contacted' => __( 'Contacted', 'whatsapp-lead-capture' ),
					'replied'   => __( 'Replied', 'whatsapp-lead-capture' ),
					'closed'    => __( 'Closed', 'whatsapp-lead-capture' ),
				);
				foreach ( $filters as $val => $label ) :
					$active = $current_status === $val ? ' is-active' : '';
					$url    = add_query_arg( array( 'page' => 'wlc-leads', 'status' => $val ), admin_url( 'admin.php' ) );
				?>
					<a href="<?php echo esc_url( $url ); ?>" class="wlc-filter-tab<?php echo esc_attr( $active ); ?>"><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</div>

			<!-- Search + Export -->
			<div class="wlc-toolbar-right">
				<form method="get" class="wlc-search-form">
					<input type="hidden" name="page"   value="wlc-leads">
					<input type="hidden" name="status" value="<?php echo esc_attr( $current_status ); ?>">
					<input type="search" name="s" class="wlc-search-input"
						value="<?php echo esc_attr( $current_search ); ?>"
						placeholder="<?php esc_attr_e( 'Search name, phone, email…', 'whatsapp-lead-capture' ); ?>">
					<button type="submit" class="wlc-btn wlc-btn--outline"><?php esc_html_e( 'Search', 'whatsapp-lead-capture' ); ?></button>
				</form>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="wlc_export_csv">
					<?php wp_nonce_field( 'wlc_export_csv' ); ?>
					<button type="submit" class="wlc-btn wlc-btn--green">📥 <?php esc_html_e( 'Export CSV', 'whatsapp-lead-capture' ); ?></button>
				</form>
			</div>

		</div>

		<!-- Bulk actions bar -->
		<div class="wlc-bulk-bar" id="wlc-bulk-bar" style="display:none;">
			<span id="wlc-bulk-count"></span>
			<button class="wlc-btn wlc-btn--danger" id="wlc-bulk-delete">🗑 <?php esc_html_e( 'Delete Selected', 'whatsapp-lead-capture' ); ?></button>
		</div>

		<!-- Table -->
		<?php if ( empty( $result['rows'] ) ) : ?>
			<div class="wlc-empty-state">
				<p>🔍 <?php esc_html_e( 'No leads found.', 'whatsapp-lead-capture' ); ?></p>
			</div>
		<?php else : ?>
		<div class="wlc-table-wrap">
			<table class="wlc-table" id="wlc-leads-table">
				<thead>
					<tr>
						<th><input type="checkbox" id="wlc-check-all" title="<?php esc_attr_e( 'Select all', 'whatsapp-lead-capture' ); ?>"></th>
						<th><?php esc_html_e( '#', 'whatsapp-lead-capture' ); ?></th>
						<th><?php esc_html_e( 'Name & Phone', 'whatsapp-lead-capture' ); ?></th>
						<th><?php esc_html_e( 'Email', 'whatsapp-lead-capture' ); ?></th>
						<th><?php esc_html_e( 'Message', 'whatsapp-lead-capture' ); ?></th>
						<th><?php esc_html_e( 'Device', 'whatsapp-lead-capture' ); ?></th>
						<th><?php esc_html_e( 'Status', 'whatsapp-lead-capture' ); ?></th>
						<th><?php esc_html_e( 'Date', 'whatsapp-lead-capture' ); ?></th>
						<th><?php esc_html_e( 'Actions', 'whatsapp-lead-capture' ); ?></th>
					</tr>
				</thead>
				<tbody>
				<?php foreach ( $result['rows'] as $lead ) :
					$wa_url = 'https://wa.me/' . preg_replace( '/[^\d]/', '', $lead->phone );
				?>
					<tr id="wlc-row-<?php echo esc_attr( $lead->id ); ?>" class="wlc-lead-row <?php echo 'new' === $lead->status ? 'wlc-row--new' : ''; ?>">
						<td><input type="checkbox" class="wlc-row-check" value="<?php echo esc_attr( $lead->id ); ?>"></td>
						<td class="wlc-id-col"><?php echo esc_html( $lead->id ); ?></td>
						<td>
							<strong><?php echo esc_html( $lead->name ?: '—' ); ?></strong><br>
							<a href="<?php echo esc_url( $wa_url ); ?>" target="_blank" class="wlc-phone-link">
								<?php echo esc_html( $lead->phone ); ?> 💬
							</a>
						</td>
						<td><?php echo esc_html( $lead->email ?: '—' ); ?></td>
						<td><span class="wlc-truncate" title="<?php echo esc_attr( $lead->message ); ?>"><?php echo esc_html( wp_trim_words( $lead->message, 8 ) ); ?></span></td>
						<td><?php echo 'mobile' === $lead->device ? '📱' : '🖥️'; ?></td>
						<td>
							<select class="wlc-status-select" data-id="<?php echo esc_attr( $lead->id ); ?>">
								<?php
								foreach ( array( 'new', 'contacted', 'replied', 'closed' ) as $st ) {
									printf(
										'<option value="%s"%s>%s</option>',
										esc_attr( $st ),
										selected( $lead->status, $st, false ),
										esc_html( ucfirst( $st ) )
									);
								}
								?>
							</select>
						</td>
						<td class="wlc-date-col"><?php echo esc_html( date_i18n( 'M j, H:i', strtotime( $lead->created_at ) ) ); ?></td>
						<td class="wlc-actions-col">
							<button class="wlc-action-btn wlc-view-lead" data-id="<?php echo esc_attr( $lead->id ); ?>" title="<?php esc_attr_e( 'View details', 'whatsapp-lead-capture' ); ?>">👁</button>
							<a href="<?php echo esc_url( $wa_url ); ?>" target="_blank" class="wlc-action-btn" title="<?php esc_attr_e( 'Open WhatsApp', 'whatsapp-lead-capture' ); ?>">💬</a>
							<button class="wlc-action-btn wlc-delete-lead" data-id="<?php echo esc_attr( $lead->id ); ?>" title="<?php esc_attr_e( 'Delete', 'whatsapp-lead-capture' ); ?>">🗑</button>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>

		<!-- Pagination -->
		<?php if ( $result['total_pages'] > 1 ) :
			$base_url = add_query_arg( array( 'page' => 'wlc-leads', 'status' => $current_status, 's' => $current_search ), admin_url( 'admin.php' ) );
		?>
		<div class="wlc-pagination">
			<?php if ( $result['paged'] > 1 ) : ?>
				<a href="<?php echo esc_url( add_query_arg( 'paged', $result['paged'] - 1, $base_url ) ); ?>" class="wlc-page-btn">← <?php esc_html_e( 'Prev', 'whatsapp-lead-capture' ); ?></a>
			<?php endif; ?>

			<?php for ( $p = 1; $p <= $result['total_pages']; $p++ ) : ?>
				<a href="<?php echo esc_url( add_query_arg( 'paged', $p, $base_url ) ); ?>"
					class="wlc-page-btn <?php echo $p === $result['paged'] ? 'is-active' : ''; ?>">
					<?php echo esc_html( $p ); ?>
				</a>
			<?php endfor; ?>

			<?php if ( $result['paged'] < $result['total_pages'] ) : ?>
				<a href="<?php echo esc_url( add_query_arg( 'paged', $result['paged'] + 1, $base_url ) ); ?>" class="wlc-page-btn"><?php esc_html_e( 'Next', 'whatsapp-lead-capture' ); ?> →</a>
			<?php endif; ?>
		</div>
		<?php endif; ?>
		<?php endif; ?>

	</div>

</div><!-- .wlc-admin-wrap -->

<!-- Lead Detail Modal -->
<div id="wlc-modal" class="wlc-modal" style="display:none;" role="dialog" aria-modal="true">
	<div class="wlc-modal-overlay" id="wlc-modal-overlay"></div>
	<div class="wlc-modal-box">
		<div class="wlc-modal-header">
			<h3 id="wlc-modal-title"><?php esc_html_e( 'Lead Details', 'whatsapp-lead-capture' ); ?></h3>
			<button class="wlc-modal-close" id="wlc-modal-close">&times;</button>
		</div>
		<div class="wlc-modal-body" id="wlc-modal-body">
			<p><?php esc_html_e( 'Loading…', 'whatsapp-lead-capture' ); ?></p>
		</div>
	</div>
</div>
