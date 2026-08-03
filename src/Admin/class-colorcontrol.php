<?php
/**
 * Reusable campaign color control.
 *
 * @package BellePopups
 */

namespace BellePopups\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renders one canonical HEX field with synchronized picker and presets.
 */
final class ColorControl {
	/**
	 * Render a color control.
	 *
	 * @param string               $id Input id.
	 * @param string               $name Field name.
	 * @param string               $label Visible label.
	 * @param string               $value Current HEX value.
	 * @param array<string,string> $input_attributes Extra canonical-input attributes.
	 * @param string               $wrapper_class Extra wrapper class.
	 * @param array<string,string> $wrapper_attributes Extra wrapper attributes.
	 * @param string               $describedby_id Additional description id.
	 */
	public function render( string $id, string $name, string $label, string $value, array $input_attributes = array(), string $wrapper_class = '', array $wrapper_attributes = array(), string $describedby_id = '' ): void {
		$error_id    = $id . '-error';
		$describedby = trim( $describedby_id . ' ' . $error_id );
		$presets     = array( '#ffffff', '#101010', '#d0963f', '#174a5b', '#8b3f5f' );
		/* translators: %s: visible color field label. */
		$picker_label = sprintf( __( 'Choose color for %s', 'bellepopups' ), $label );
		/* translators: %s: visible color field label. */
		$presets_label = sprintf( __( 'Quick colors for %s', 'bellepopups' ), $label );
		?>
		<div class="bellepopups-field bellepopups-field--color bellepopups-color-control <?php echo esc_attr( $wrapper_class ); ?>" data-bellepopups-color-control <?php $this->render_attributes( $wrapper_attributes ); ?>>
			<label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label>
			<div class="bellepopups-color-control__inputs">
				<input
					id="<?php echo esc_attr( $id ); ?>"
					class="bellepopups-color-control__hex"
					type="text"
					name="<?php echo esc_attr( $name ); ?>"
					value="<?php echo esc_attr( $value ); ?>"
					pattern="^#[0-9A-Fa-f]{6}$"
					maxlength="7"
					inputmode="text"
					autocomplete="off"
					spellcheck="false"
					aria-describedby="<?php echo esc_attr( $describedby ); ?>"
					aria-invalid="false"
					data-bellepopups-color-text
					<?php $this->render_attributes( $input_attributes ); ?>
				/>
				<input
					class="bellepopups-color-control__picker"
					type="color"
					value="<?php echo esc_attr( $value ); ?>"
					aria-label="<?php echo esc_attr( $picker_label ); ?>"
					data-bellepopups-color-picker
				/>
			</div>
			<div class="bellepopups-color-control__presets" role="group" aria-label="<?php echo esc_attr( $presets_label ); ?>">
				<?php foreach ( $presets as $preset ) : ?>
					<button class="bellepopups-color-control__preset" type="button" value="<?php echo esc_attr( $preset ); ?>" style="--bellepopups-color-preset: <?php echo esc_attr( $preset ); ?>;" aria-label="<?php echo esc_attr( $preset ); ?>" title="<?php echo esc_attr( $preset ); ?>" data-bellepopups-color-preset></button>
				<?php endforeach; ?>
			</div>
			<p id="<?php echo esc_attr( $error_id ); ?>" class="bellepopups-color-control__error" data-bellepopups-color-error hidden><?php echo esc_html__( 'Enter a hexadecimal color in the format #RRGGBB.', 'bellepopups' ); ?></p>
		</div>
		<?php
	}

	/**
	 * Render a trusted attribute map with escaped values.
	 *
	 * @param array<string,string> $attributes Attributes.
	 */
	private function render_attributes( array $attributes ): void {
		foreach ( $attributes as $name => $value ) {
			if ( 1 !== preg_match( '/^[a-z][a-z0-9_-]*$/', $name ) ) {
				continue;
			}

			echo ' ' . esc_attr( $name ) . '="' . esc_attr( $value ) . '"';
		}
	}
}
