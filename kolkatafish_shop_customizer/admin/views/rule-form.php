<?php
/**
 * Add/Edit Pincode Rule Form.
 *
 * @package KolkataFish\ShopCustomizer
 * @var object|null $rule Existing rule object or null for new.
 */

defined( 'ABSPATH' ) || exit;

$is_edit = null !== $rule;
$errors = get_transient( 'kolkatafish_sc_form_errors' );
delete_transient( 'kolkatafish_sc_form_errors' );
?>

<div class="wrap">
	<h2>
		<?php echo $is_edit ? esc_html__( 'Edit Pincode Rule', 'kolkatafish-shop-customizer' ) : esc_html__( 'Add Pincode Rule', 'kolkatafish-shop-customizer' ); ?>
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=kolkatafish-shop-customizer' ) ); ?>" class="button button-secondary">
			<?php esc_html_e( 'Back to List', 'kolkatafish-shop-customizer' ); ?>
		</a>
	</h2>

	<?php if ( ! empty( $errors ) ) : ?>
		<div class="notice notice-error">
			<ul>
				<?php foreach ( $errors as $error ) : ?>
					<li><?php echo esc_html( $error ); ?></li>
				<?php endforeach; ?>
			</ul>
		</div>
	<?php endif; ?>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="kolkatafish-rule-form">
		<?php wp_nonce_field( 'kolkatafish_sc_save_rule', '_wpnonce' ); ?>
		<input type="hidden" name="action" value="kolkatafish_sc_save_rule" />
		<input type="hidden" name="rule_id" value="<?php echo $is_edit ? esc_attr( $rule->id ) : '0'; ?>" />

		<table class="form-table">
			<tbody>
				<tr>
					<th scope="row">
						<label for="pincode"><?php esc_html_e( 'Pincode', 'kolkatafish-shop-customizer' ); ?> <span class="required">*</span></label>
					</th>
					<td>
						<input type="text" id="pincode" name="pincode" value="<?php echo $is_edit ? esc_attr( $rule->pincode ) : ''; ?>" maxlength="6" pattern="[0-9]{3,10}" inputmode="numeric" class="regular-text" required />
						<p class="description"><?php esc_html_e( 'Only digits, 3-10 characters.', 'kolkatafish-shop-customizer' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="is_serviceable"><?php esc_html_e( 'Serviceable', 'kolkatafish-shop-customizer' ); ?></label>
					</th>
					<td>
						<select id="is_serviceable" name="is_serviceable" class="regular-text">
							<option value="1" <?php selected( $is_edit && $rule->is_serviceable, true ); ?>><?php esc_html_e( 'Yes', 'kolkatafish-shop-customizer' ); ?></option>
							<option value="0" <?php selected( $is_edit && ! $rule->is_serviceable, true ); ?>><?php esc_html_e( 'No', 'kolkatafish-shop-customizer' ); ?></option>
						</select>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="minimum_order"><?php esc_html_e( 'Minimum Order', 'kolkatafish-shop-customizer' ); ?> <span class="required">*</span></label>
					</th>
					<td>
						<input type="number" id="minimum_order" name="minimum_order" value="<?php echo $is_edit ? esc_attr( $rule->minimum_order ) : '0'; ?>" min="0" step="0.01" class="regular-text" required />
						<p class="description"><?php esc_html_e( 'Minimum order amount. Use 0 for no minimum.', 'kolkatafish-shop-customizer' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="status"><?php esc_html_e( 'Status', 'kolkatafish-shop-customizer' ); ?></label>
					</th>
					<td>
						<select id="status" name="status" class="regular-text">
							<option value="enabled" <?php selected( $is_edit && 'enabled' === $rule->status, true ); ?>><?php esc_html_e( 'Enabled', 'kolkatafish-shop-customizer' ); ?></option>
							<option value="disabled" <?php selected( $is_edit && 'disabled' === $rule->status, true ); ?>><?php esc_html_e( 'Disabled', 'kolkatafish-shop-customizer' ); ?></option>
						</select>
					</td>
				</tr>
			</tbody>
		</table>

		<p class="submit">
			<button type="submit" class="button button-primary">
				<?php echo $is_edit ? esc_html__( 'Update Rule', 'kolkatafish-shop-customizer' ) : esc_html__( 'Add Rule', 'kolkatafish-shop-customizer' ); ?>
			</button>
		</p>
	</form>
</div>
