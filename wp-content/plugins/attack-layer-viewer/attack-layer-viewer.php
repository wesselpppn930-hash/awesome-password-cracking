<?php
/**
 * Plugin Name: ATT&CK Layer Viewer
 * Plugin URI: https://github.com/wesselpppn930-hash/awesome-password-cracking
 * Description: Import and display defensive MITRE ATT&CK Navigator layer files as readable technique tables.
 * Version: 1.0.0
 * Author: GitHub Copilot
 * License: CC0-1.0
 * Text Domain: attack-layer-viewer
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'ATTACK_LAYER_VIEWER_VERSION', '1.0.0' );
define( 'ATTACK_LAYER_VIEWER_OPTION', 'attack_layer_viewer_layer' );

final class Attack_Layer_Viewer {
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'register_admin_page' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend_assets' ) );
		add_shortcode( 'attack_layer', array( $this, 'render_shortcode' ) );
	}

	public function register_admin_page() {
		add_options_page(
			__( 'ATT&CK Layer Viewer', 'attack-layer-viewer' ),
			__( 'ATT&CK Layer', 'attack-layer-viewer' ),
			'manage_options',
			'attack-layer-viewer',
			array( $this, 'render_admin_page' )
		);
	}

	public function enqueue_admin_assets( $hook ) {
		if ( 'settings_page_attack-layer-viewer' !== $hook ) {
			return;
		}
		wp_enqueue_style(
			'attack-layer-viewer',
			plugins_url( 'assets/attack-layer-viewer.css', __FILE__ ),
			array(),
			ATTACK_LAYER_VIEWER_VERSION
		);
	}

	public function enqueue_frontend_assets() {
		wp_enqueue_style(
			'attack-layer-viewer',
			plugins_url( 'assets/attack-layer-viewer.css', __FILE__ ),
			array(),
			ATTACK_LAYER_VIEWER_VERSION
		);
	}

	private function get_saved_layer() {
		$layer = get_option( ATTACK_LAYER_VIEWER_OPTION );
		return is_array( $layer ) ? $layer : $this->load_default_layer();
	}

	private function load_default_layer() {
		$file = plugin_dir_path( __FILE__ ) . 'data/lightspy-example.json';
		if ( ! file_exists( $file ) ) {
			return array(
				'name'       => __( 'No ATT&CK layer loaded', 'attack-layer-viewer' ),
				'techniques' => array(),
			);
		}

		$json = json_decode( file_get_contents( $file ), true );
		return is_array( $json ) ? $json : array(
			'name'       => __( 'No valid ATT&CK layer loaded', 'attack-layer-viewer' ),
			'techniques' => array(),
		);
	}

	private function sanitize_layer( $layer ) {
		$clean = array(
			'name'        => isset( $layer['name'] ) ? sanitize_text_field( $layer['name'] ) : __( 'Imported ATT&CK layer', 'attack-layer-viewer' ),
			'description' => isset( $layer['description'] ) ? sanitize_textarea_field( $layer['description'] ) : '',
			'techniques'  => array(),
		);

		if ( ! empty( $layer['techniques'] ) && is_array( $layer['techniques'] ) ) {
			foreach ( $layer['techniques'] as $technique ) {
				if ( ! is_array( $technique ) || empty( $technique['techniqueID'] ) ) {
					continue;
				}

				$clean['techniques'][] = array(
					'techniqueID'       => sanitize_text_field( $technique['techniqueID'] ),
					'comment'           => isset( $technique['comment'] ) ? sanitize_textarea_field( $technique['comment'] ) : '',
					'score'             => isset( $technique['score'] ) ? absint( $technique['score'] ) : 0,
					'showSubtechniques' => ! empty( $technique['showSubtechniques'] ),
				);
			}
		}

		return $clean;
	}

	public function render_admin_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'attack-layer-viewer' ) );
		}

		$message = '';
		if ( isset( $_POST['attack_layer_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['attack_layer_nonce'] ) ), 'attack_layer_save' ) ) {
			$json_text = '';
			if ( ! empty( $_FILES['attack_layer_file']['tmp_name'] ) ) {
				$uploaded_file = (string) wp_unslash( $_FILES['attack_layer_file']['tmp_name'] );
				if ( is_uploaded_file( $uploaded_file ) ) {
					$file_size = filesize( $uploaded_file );
					if ( false !== $file_size && $file_size <= 2 * 1024 * 1024 ) {
						$json_text = file_get_contents( $uploaded_file );
					} else {
						$message = '<div class="notice notice-error"><p>' . esc_html__( 'The uploaded file must be valid JSON and smaller than 2 MB.', 'attack-layer-viewer' ) . '</p></div>';
					}
				}
			} elseif ( isset( $_POST['attack_layer_json'] ) ) {
				$json_text = wp_unslash( $_POST['attack_layer_json'] );
			}

			if ( $json_text !== '' ) {
				$layer = json_decode( $json_text, true );
				if ( ! is_array( $layer ) || ! isset( $layer['techniques'] ) || ! is_array( $layer['techniques'] ) ) {
					$message = '<div class="notice notice-error"><p>' . esc_html__( 'Invalid ATT&CK layer: JSON must contain a techniques array.', 'attack-layer-viewer' ) . '</p></div>';
				} else {
					update_option( ATTACK_LAYER_VIEWER_OPTION, $this->sanitize_layer( $layer ), false );
					$message = '<div class="notice notice-success"><p>' . esc_html__( 'ATT&CK layer imported successfully.', 'attack-layer-viewer' ) . '</p></div>';
				}
			} elseif ( isset( $_POST['attack_layer_reset'] ) ) {
				delete_option( ATTACK_LAYER_VIEWER_OPTION );
				$message = '<div class="notice notice-success"><p>' . esc_html__( 'The built-in example layer has been restored.', 'attack-layer-viewer' ) . '</p></div>';
			}
		}

		$layer = $this->get_saved_layer();
		?>
		<div class="wrap attack-layer-admin">
			<h1><?php echo esc_html__( 'ATT&CK Layer Viewer', 'attack-layer-viewer' ); ?></h1>
			<?php echo $message; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<p><?php echo esc_html__( 'Import a defensive MITRE ATT&CK Navigator layer. The plugin does not execute, download, or collect anything referenced by the layer.', 'attack-layer-viewer' ); ?></p>

			<form method="post" enctype="multipart/form-data">
				<?php wp_nonce_field( 'attack_layer_save', 'attack_layer_nonce' ); ?>
				<table class="form-table" role="presentation">
					<tbody>
						<tr>
							<th scope="row"><label for="attack_layer_file"><?php echo esc_html__( 'Upload JSON file', 'attack-layer-viewer' ); ?></label></th>
							<td><input type="file" id="attack_layer_file" name="attack_layer_file" accept=".json,application/json"></td>
						</tr>
						<tr>
							<th scope="row"><label for="attack_layer_json"><?php echo esc_html__( 'Or paste JSON', 'attack-layer-viewer' ); ?></label></th>
							<td><textarea id="attack_layer_json" name="attack_layer_json" rows="12" class="large-text code"></textarea></td>
						</tr>
					</tbody>
				</table>
				<p>
					<button type="submit" class="button button-primary"><?php echo esc_html__( 'Import layer', 'attack-layer-viewer' ); ?></button>
					<button type="submit" name="attack_layer_reset" value="1" class="button"><?php echo esc_html__( 'Restore example', 'attack-layer-viewer' ); ?></button>
				</p>
			</form>

			<h2><?php echo esc_html__( 'Shortcode', 'attack-layer-viewer' ); ?></h2>
			<code>[attack_layer]</code>

			<h2><?php echo esc_html__( 'Current layer preview', 'attack-layer-viewer' ); ?></h2>
			<?php echo $this->render_layer( $layer ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</div>
		<?php
	}

	private function technique_name( $id ) {
		$names = array(
			'T1071'       => 'Application Layer Protocol',
			'T1071.001'   => 'Web Protocols',
			'T1123'       => 'Audio Capture',
			'T1217'       => 'Browser Information Discovery',
			'T1555'       => 'Credentials from Password Stores',
			'T1555.001'   => 'Keychain',
			'T1480'       => 'Execution Guardrails',
			'T1041'       => 'Exfiltration Over C2 Channel',
			'T1083'       => 'File and Directory Discovery',
			'T1105'       => 'Ingress Tool Transfer',
			'T1046'       => 'Network Service Discovery',
			'T1027'       => 'Obfuscated Files or Information',
			'T1027.001'   => 'Binary Padding',
			'T1027.013'   => 'Encrypted/Encoded File',
			'T1057'       => 'Process Discovery',
			'T1113'       => 'Screen Capture',
			'T1129'       => 'Shared Modules',
			'T1518'       => 'Software Discovery',
			'T1082'       => 'System Information Discovery',
		);

		return isset( $names[ $id ] ) ? $names[ $id ] : __( 'ATT&CK technique', 'attack-layer-viewer' );
	}

	private function render_comment( $comment ) {
		if ( '' === $comment ) {
			return '';
		}

		$comment = preg_replace( '/\[([^\]]+)\]\(https?:\/\/[^)]+\)/', '$1', $comment );
		$comment = preg_replace( '/\[(?:Citation: )?([^\]]+)\]\([^)]+\)/', '$1', $comment );
		return wp_strip_all_tags( $comment );
	}

	private function render_layer( $layer ) {
		$name       = isset( $layer['name'] ) ? sanitize_text_field( $layer['name'] ) : __( 'ATT&CK layer', 'attack-layer-viewer' );
		$description = isset( $layer['description'] ) ? sanitize_textarea_field( $layer['description'] ) : '';
		$techniques = isset( $layer['techniques'] ) && is_array( $layer['techniques'] ) ? $layer['techniques'] : array();

		ob_start();
		?>
		<section class="attack-layer" aria-label="<?php echo esc_attr( $name ); ?>">
			<h2><?php echo esc_html( $name ); ?></h2>
			<?php if ( $description ) : ?>
				<p class="attack-layer-description"><?php echo esc_html( $description ); ?></p>
			<?php endif; ?>
			<?php if ( empty( $techniques ) ) : ?>
				<p><?php echo esc_html__( 'No techniques are present in this layer.', 'attack-layer-viewer' ); ?></p>
			<?php else : ?>
				<div class="attack-layer-table-wrap">
					<table class="attack-layer-table">
						<thead>
							<tr>
								<th scope="col"><?php echo esc_html__( 'Technique', 'attack-layer-viewer' ); ?></th>
								<th scope="col"><?php echo esc_html__( 'Name', 'attack-layer-viewer' ); ?></th>
								<th scope="col"><?php echo esc_html__( 'Defensive context', 'attack-layer-viewer' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $techniques as $technique ) :
								$id      = isset( $technique['techniqueID'] ) ? sanitize_text_field( $technique['techniqueID'] ) : '';
								$comment = isset( $technique['comment'] ) ? $this->render_comment( $technique['comment'] ) : '';
								?>
								<tr>
									<td><span class="attack-technique-id"><?php echo esc_html( $id ); ?></span></td>
									<td><?php echo esc_html( $this->technique_name( $id ) ); ?></td>
									<td><?php echo esc_html( $comment ); ?></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			<?php endif; ?>
		</section>
		<?php
		return ob_get_clean();
	}

	public function render_shortcode( $atts = array() ) {
		$atts = shortcode_atts(
			array(
				'title' => '',
			),
			$atts,
			'attack_layer'
		);

		$layer = $this->get_saved_layer();
		if ( '' !== $atts['title'] ) {
			$layer['name'] = sanitize_text_field( $atts['title'] );
		}

		return $this->render_layer( $layer );
	}
}

new Attack_Layer_Viewer();
