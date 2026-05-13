<?php
/**
 * Action dispatcher: lê POST com csk_action=foo, valida nonce + capability,
 * delega pra handler correspondente, seta flash, redirect 303.
 *
 * Cada handler é um método estático que retorna a URL de redirect.
 * Convenções:
 * - Nonce: nome do action ('csk_' . $action)
 * - Capability sempre 'manage_woocommerce'
 *
 * @package ClubesmkPainel
 */

namespace ClubesmkPainel;

defined( 'ABSPATH' ) || exit;

final class Actions {

	private const HANDLERS = [
		'order_update_status'    => [ self::class, 'order_update_status' ],
		'order_add_note'         => [ self::class, 'order_add_note' ],
		'order_update_tracking'  => [ self::class, 'order_update_tracking' ],
		'order_update_billing'   => [ self::class, 'order_update_billing' ],
		'order_update_shipping'  => [ self::class, 'order_update_shipping' ],
		'order_item_update_qty'  => [ self::class, 'order_item_update_qty' ],
		'order_item_remove'      => [ self::class, 'order_item_remove' ],
		'order_item_add'         => [ self::class, 'order_item_add' ],
		'order_update_shipping_total' => [ self::class, 'order_update_shipping_total' ],
		'order_apply_coupon'     => [ self::class, 'order_apply_coupon' ],
		'order_remove_coupon'    => [ self::class, 'order_remove_coupon' ],
		'order_recalculate'      => [ self::class, 'order_recalculate' ],
		'order_delete'           => [ self::class, 'order_delete' ],
		'product_quick_edit'     => [ self::class, 'product_quick_edit' ],
		'product_create'         => [ self::class, 'product_create' ],
		'product_duplicate'      => [ self::class, 'product_duplicate' ],
		'product_update_content' => [ self::class, 'product_update_content' ],
		'product_update_image'   => [ self::class, 'product_update_image' ],
		'product_remove_image'   => [ self::class, 'product_remove_image' ],
		'product_update_terms'   => [ self::class, 'product_update_terms' ],
		'product_delete'         => [ self::class, 'product_delete' ],
		'product_attribute_save'    => [ self::class, 'product_attribute_save' ],
		'product_attribute_remove'  => [ self::class, 'product_attribute_remove' ],
		'product_variations_generate' => [ self::class, 'product_variations_generate' ],
		'product_variation_update'  => [ self::class, 'product_variation_update' ],
		'product_variation_remove'  => [ self::class, 'product_variation_remove' ],
		'coupon_save'            => [ self::class, 'coupon_save' ],
		'coupon_delete'          => [ self::class, 'coupon_delete' ],
		'category_save'          => [ self::class, 'category_save' ],
		'category_delete'        => [ self::class, 'category_delete' ],
		'stock_bulk_update'      => [ self::class, 'stock_bulk_update' ],
		'review_moderate'        => [ self::class, 'review_moderate' ],
		'customer_update'        => [ self::class, 'customer_update' ],
	];

	/**
	 * Roda no início do dispatch. Se for POST e tiver action válida, processa.
	 * Sempre redireciona (303) e exit — o GET seguinte renderiza com flash.
	 */
	public static function maybe_handle(): void {
		if ( ( $_SERVER['REQUEST_METHOD'] ?? 'GET' ) !== 'POST' ) {
			return;
		}

		$action = isset( $_POST['csk_action'] ) ? sanitize_key( wp_unslash( $_POST['csk_action'] ) ) : '';
		if ( $action === '' || ! isset( self::HANDLERS[ $action ] ) ) {
			return;
		}

		if ( ! current_user_can( Auth::REQUIRED_CAP ) ) {
			Flash::set( 'error', __( 'Você não tem permissão para essa ação.', 'clubesmk-painel' ) );
			wp_safe_redirect( Router::url( '' ), 303 );
			exit;
		}

		$nonce_field = 'csk_nonce';
		$nonce       = isset( $_POST[ $nonce_field ] ) ? sanitize_text_field( wp_unslash( $_POST[ $nonce_field ] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'csk_' . $action ) ) {
			Flash::set( 'error', __( 'Sessão expirada. Recarregue a página e tente de novo.', 'clubesmk-painel' ) );
			wp_safe_redirect( Router::url( '' ), 303 );
			exit;
		}

		$handler = self::HANDLERS[ $action ];
		$redirect = call_user_func( $handler, $_POST );

		wp_safe_redirect( $redirect ?: Router::url( '' ), 303 );
		exit;
	}

	// =========================================================
	// Pedidos
	// =========================================================

	private static function order_update_status( array $post ): string {
		$order_id   = (int) ( $post['order_id'] ?? 0 );
		$new_status = sanitize_key( wp_unslash( $post['new_status'] ?? '' ) );
		$order      = Data::get_order( $order_id );

		if ( ! $order ) {
			Flash::set( 'error', __( 'Pedido não encontrado.', 'clubesmk-painel' ) );
			return Router::url( 'pedidos' );
		}

		$valid_statuses = array_keys( wc_get_order_statuses() );
		$prefixed       = 'wc-' . $new_status;
		if ( ! in_array( $prefixed, $valid_statuses, true ) ) {
			Flash::set( 'error', __( 'Status inválido.', 'clubesmk-painel' ) );
			return Router::url( 'pedidos/' . $order_id );
		}

		$order->update_status( $new_status, __( 'Status alterado pelo painel.', 'clubesmk-painel' ) );
		Flash::set( 'success', __( 'Status atualizado.', 'clubesmk-painel' ) );

		return Router::url( 'pedidos/' . $order_id );
	}

	private static function order_add_note( array $post ): string {
		$order_id  = (int) ( $post['order_id'] ?? 0 );
		$note      = trim( wp_unslash( $post['note'] ?? '' ) );
		$is_to_customer = ! empty( $post['note_to_customer'] );
		$order     = Data::get_order( $order_id );

		if ( ! $order ) {
			Flash::set( 'error', __( 'Pedido não encontrado.', 'clubesmk-painel' ) );
			return Router::url( 'pedidos' );
		}

		if ( $note === '' ) {
			Flash::set( 'error', __( 'A nota está vazia.', 'clubesmk-painel' ) );
			return Router::url( 'pedidos/' . $order_id );
		}

		$order->add_order_note(
			wp_kses_post( $note ),
			$is_to_customer ? 1 : 0,
			true
		);

		Flash::set( 'success', __( 'Nota adicionada.', 'clubesmk-painel' ) );
		return Router::url( 'pedidos/' . $order_id );
	}

	private static function order_update_tracking( array $post ): string {
		$order_id = (int) ( $post['order_id'] ?? 0 );
		$tracking = sanitize_text_field( wp_unslash( $post['tracking'] ?? '' ) );
		$order    = Data::get_order( $order_id );

		if ( ! $order ) {
			Flash::set( 'error', __( 'Pedido não encontrado.', 'clubesmk-painel' ) );
			return Router::url( 'pedidos' );
		}

		$order->update_meta_data( '_melhor_envio_tracking', $tracking );
		$order->save();

		Flash::set( 'success', $tracking !== '' ? __( 'Rastreio atualizado.', 'clubesmk-painel' ) : __( 'Rastreio removido.', 'clubesmk-painel' ) );
		return Router::url( 'pedidos/' . $order_id );
	}

	private static function require_order( array $post ): ?\WC_Order {
		$id    = (int) ( $post['order_id'] ?? 0 );
		$order = Data::get_order( $id );
		if ( ! $order ) {
			Flash::set( 'error', __( 'Pedido não encontrado.', 'clubesmk-painel' ) );
		}
		return $order;
	}

	private static function order_update_billing( array $post ): string {
		$order = self::require_order( $post );
		if ( ! $order ) {
			return Router::url( 'pedidos' );
		}

		$fields = [ 'first_name', 'last_name', 'company', 'address_1', 'address_2', 'city', 'state', 'postcode', 'country', 'email', 'phone' ];
		foreach ( $fields as $f ) {
			if ( ! isset( $post[ 'billing_' . $f ] ) ) {
				continue;
			}
			$value = sanitize_text_field( wp_unslash( $post[ 'billing_' . $f ] ) );
			$setter = 'set_billing_' . $f;
			if ( method_exists( $order, $setter ) ) {
				$order->$setter( $value );
			}
		}
		$order->save();

		Flash::set( 'success', __( 'Endereço de cobrança atualizado.', 'clubesmk-painel' ) );
		return Router::url( 'pedidos/' . $order->get_id() );
	}

	private static function order_update_shipping( array $post ): string {
		$order = self::require_order( $post );
		if ( ! $order ) {
			return Router::url( 'pedidos' );
		}

		$fields = [ 'first_name', 'last_name', 'company', 'address_1', 'address_2', 'city', 'state', 'postcode', 'country' ];
		foreach ( $fields as $f ) {
			if ( ! isset( $post[ 'shipping_' . $f ] ) ) {
				continue;
			}
			$value = sanitize_text_field( wp_unslash( $post[ 'shipping_' . $f ] ) );
			$setter = 'set_shipping_' . $f;
			if ( method_exists( $order, $setter ) ) {
				$order->$setter( $value );
			}
		}
		$order->save();

		Flash::set( 'success', __( 'Endereço de entrega atualizado.', 'clubesmk-painel' ) );
		return Router::url( 'pedidos/' . $order->get_id() );
	}

	private static function order_item_update_qty( array $post ): string {
		$order = self::require_order( $post );
		if ( ! $order ) {
			return Router::url( 'pedidos' );
		}

		$item_id = (int) ( $post['item_id'] ?? 0 );
		$qty     = max( 1, (int) ( $post['qty'] ?? 1 ) );
		$item    = $order->get_item( $item_id );

		if ( ! $item || ! $item instanceof \WC_Order_Item_Product ) {
			Flash::set( 'error', __( 'Item não encontrado.', 'clubesmk-painel' ) );
			return Router::url( 'pedidos/' . $order->get_id() );
		}

		$product = $item->get_product();
		$unit    = $product ? (float) $product->get_price() : ( (float) $item->get_total() / max( 1, (int) $item->get_quantity() ) );

		$item->set_quantity( $qty );
		$item->set_subtotal( $unit * $qty );
		$item->set_total( $unit * $qty );
		$item->save();
		$order->calculate_totals();

		Flash::set( 'success', __( 'Quantidade atualizada.', 'clubesmk-painel' ) );
		return Router::url( 'pedidos/' . $order->get_id() );
	}

	private static function order_item_remove( array $post ): string {
		$order = self::require_order( $post );
		if ( ! $order ) {
			return Router::url( 'pedidos' );
		}

		$item_id = (int) ( $post['item_id'] ?? 0 );
		$order->remove_item( $item_id );
		$order->save();
		$order->calculate_totals();

		Flash::set( 'success', __( 'Item removido.', 'clubesmk-painel' ) );
		return Router::url( 'pedidos/' . $order->get_id() );
	}

	private static function order_item_add( array $post ): string {
		$order = self::require_order( $post );
		if ( ! $order ) {
			return Router::url( 'pedidos' );
		}

		$product_id = (int) ( $post['product_id'] ?? 0 );
		$qty        = max( 1, (int) ( $post['qty'] ?? 1 ) );
		$product    = wc_get_product( $product_id );

		if ( ! $product ) {
			Flash::set( 'error', __( 'Produto não encontrado.', 'clubesmk-painel' ) );
			return Router::url( 'pedidos/' . $order->get_id() );
		}

		$order->add_product( $product, $qty );
		$order->calculate_totals();

		Flash::set( 'success', __( 'Item adicionado.', 'clubesmk-painel' ) );
		return Router::url( 'pedidos/' . $order->get_id() );
	}

	private static function order_update_shipping_total( array $post ): string {
		$order = self::require_order( $post );
		if ( ! $order ) {
			return Router::url( 'pedidos' );
		}

		$total  = wc_format_decimal( wp_unslash( $post['shipping_total'] ?? '0' ) );
		$method = sanitize_text_field( wp_unslash( $post['shipping_method'] ?? '' ) );

		$shipping_items = $order->get_items( 'shipping' );
		$first          = $shipping_items ? reset( $shipping_items ) : null;

		if ( $first instanceof \WC_Order_Item_Shipping ) {
			$first->set_total( (string) $total );
			if ( $method !== '' ) {
				$first->set_method_title( $method );
			}
			$first->save();
		} else {
			$item = new \WC_Order_Item_Shipping();
			$item->set_method_title( $method !== '' ? $method : __( 'Frete', 'clubesmk-painel' ) );
			$item->set_total( (string) $total );
			$order->add_item( $item );
		}

		$order->calculate_totals();

		Flash::set( 'success', __( 'Frete atualizado.', 'clubesmk-painel' ) );
		return Router::url( 'pedidos/' . $order->get_id() );
	}

	private static function order_apply_coupon( array $post ): string {
		$order = self::require_order( $post );
		if ( ! $order ) {
			return Router::url( 'pedidos' );
		}

		$code = trim( strtolower( sanitize_text_field( wp_unslash( $post['code'] ?? '' ) ) ) );
		if ( $code === '' ) {
			Flash::set( 'error', __( 'Informe o código.', 'clubesmk-painel' ) );
			return Router::url( 'pedidos/' . $order->get_id() );
		}

		$result = $order->apply_coupon( $code );
		if ( is_wp_error( $result ) ) {
			Flash::set( 'error', $result->get_error_message() );
		} else {
			Flash::set( 'success', __( 'Cupom aplicado.', 'clubesmk-painel' ) );
		}

		return Router::url( 'pedidos/' . $order->get_id() );
	}

	private static function order_remove_coupon( array $post ): string {
		$order = self::require_order( $post );
		if ( ! $order ) {
			return Router::url( 'pedidos' );
		}

		$code = trim( strtolower( sanitize_text_field( wp_unslash( $post['code'] ?? '' ) ) ) );
		if ( $code !== '' ) {
			$order->remove_coupon( $code );
			$order->calculate_totals();
		}

		Flash::set( 'success', __( 'Cupom removido.', 'clubesmk-painel' ) );
		return Router::url( 'pedidos/' . $order->get_id() );
	}

	private static function order_recalculate( array $post ): string {
		$order = self::require_order( $post );
		if ( ! $order ) {
			return Router::url( 'pedidos' );
		}

		$order->calculate_totals();
		Flash::set( 'success', __( 'Totais recalculados.', 'clubesmk-painel' ) );
		return Router::url( 'pedidos/' . $order->get_id() );
	}

	private static function order_delete( array $post ): string {
		$order = self::require_order( $post );
		if ( ! $order ) {
			return Router::url( 'pedidos' );
		}

		$order->delete( false ); // false = lixeira (não force)
		Flash::set( 'success', __( 'Pedido movido para a lixeira.', 'clubesmk-painel' ) );
		return Router::url( 'pedidos' );
	}

	// =========================================================
	// Produtos
	// =========================================================

	private static function product_quick_edit( array $post ): string {
		$product_id = (int) ( $post['product_id'] ?? 0 );
		$product    = Data::get_product( $product_id );

		if ( ! $product ) {
			Flash::set( 'error', __( 'Produto não encontrado.', 'clubesmk-painel' ) );
			return Router::url( 'produtos' );
		}

		$status = sanitize_key( wp_unslash( $post['status'] ?? 'publish' ) );

		// Em produtos variáveis preço/estoque ficam nas variações filhas — nem
		// mostramos no form. Só atualizamos preço/estoque se o input veio (i.e.,
		// é simples).
		if ( isset( $post['regular_price'] ) ) {
			$regular_price = wc_format_decimal( wp_unslash( $post['regular_price'] ) );
			$product->set_regular_price( (string) $regular_price );
		}

		if ( isset( $post['sale_price'] ) ) {
			$sale_price = wc_format_decimal( wp_unslash( $post['sale_price'] ) );
			$product->set_sale_price( $sale_price !== '' ? (string) $sale_price : '' );
		}

		if ( isset( $post['stock_qty'] ) ) {
			$stock_qty_raw = wp_unslash( $post['stock_qty'] );
			if ( $stock_qty_raw === '' ) {
				$product->set_manage_stock( false );
			} else {
				$product->set_manage_stock( true );
				$product->set_stock_quantity( (int) $stock_qty_raw );
				$product->set_stock_status( ( (int) $stock_qty_raw ) > 0 ? 'instock' : 'outofstock' );
			}
		}

		if ( in_array( $status, [ 'publish', 'draft', 'pending' ], true ) ) {
			$product->set_status( $status );
		}

		$product->save();

		Flash::set( 'success', __( 'Produto atualizado.', 'clubesmk-painel' ) );
		return Router::url( 'produtos/' . $product_id );
	}

	private static function product_create( array $post ): string {
		$title = sanitize_text_field( wp_unslash( $post['title'] ?? '' ) );
		if ( $title === '' ) {
			Flash::set( 'error', __( 'O título é obrigatório.', 'clubesmk-painel' ) );
			return Router::url( 'produtos/novo' );
		}

		$type = sanitize_key( wp_unslash( $post['type'] ?? 'simple' ) );
		if ( $type === 'variable' ) {
			$product = new \WC_Product_Variable();
		} else {
			$product = new \WC_Product_Simple();
		}
		$product->set_name( $title );
		$product->set_status( 'publish' );

		$short_desc = wp_kses_post( wp_unslash( $post['short_description'] ?? '' ) );
		if ( $short_desc !== '' ) {
			$product->set_short_description( $short_desc );
		}

		$desc = wp_kses_post( wp_unslash( $post['description'] ?? '' ) );
		if ( $desc !== '' ) {
			$product->set_description( $desc );
		}

		// Preço e estoque no nível do produto só fazem sentido pra simples.
		// Em variável esses campos ficam nas variações.
		if ( $type !== 'variable' ) {
			$regular_price = isset( $post['regular_price'] ) ? wc_format_decimal( wp_unslash( $post['regular_price'] ) ) : '';
			if ( $regular_price !== '' ) {
				$product->set_regular_price( (string) $regular_price );
			}

			$sale_price = isset( $post['sale_price'] ) ? wc_format_decimal( wp_unslash( $post['sale_price'] ) ) : '';
			if ( $sale_price !== '' ) {
				$product->set_sale_price( (string) $sale_price );
			}

			$stock_qty_raw = wp_unslash( $post['stock_qty'] ?? '' );
			if ( $stock_qty_raw !== '' ) {
				$product->set_manage_stock( true );
				$product->set_stock_quantity( (int) $stock_qty_raw );
				$product->set_stock_status( ( (int) $stock_qty_raw ) > 0 ? 'instock' : 'outofstock' );
			}
		}

		$sku = sanitize_text_field( wp_unslash( $post['sku'] ?? '' ) );
		if ( $sku !== '' ) {
			$product->set_sku( $sku );
		}

		$cat_ids = isset( $post['categories'] ) && is_array( $post['categories'] )
			? array_map( 'intval', $post['categories'] )
			: [];
		if ( ! empty( $cat_ids ) ) {
			$product->set_category_ids( $cat_ids );
		}

		$product_id = $product->save();

		// Upload da imagem destacada
		if ( ! empty( $_FILES['featured_image']['name'] ) ) {
			require_once ABSPATH . 'wp-admin/includes/image.php';
			require_once ABSPATH . 'wp-admin/includes/file.php';
			require_once ABSPATH . 'wp-admin/includes/media.php';

			$attachment_id = media_handle_upload( 'featured_image', $product_id );
			if ( ! is_wp_error( $attachment_id ) ) {
				set_post_thumbnail( $product_id, $attachment_id );
			}
		}

		Flash::set( 'success', __( 'Produto criado.', 'clubesmk-painel' ) );
		return Router::url( 'produtos/' . $product_id );
	}

	private static function require_product( array $post ): ?\WC_Product {
		$id      = (int) ( $post['product_id'] ?? 0 );
		$product = Data::get_product( $id );
		if ( ! $product ) {
			Flash::set( 'error', __( 'Produto não encontrado.', 'clubesmk-painel' ) );
		}
		return $product;
	}

	private static function product_update_content( array $post ): string {
		$product = self::require_product( $post );
		if ( ! $product ) {
			return Router::url( 'produtos' );
		}

		$title = sanitize_text_field( wp_unslash( $post['title'] ?? '' ) );
		if ( $title === '' ) {
			Flash::set( 'error', __( 'O título não pode ficar vazio.', 'clubesmk-painel' ) );
			return Router::url( 'produtos/' . $product->get_id() );
		}

		$product->set_name( $title );
		$product->set_sku( sanitize_text_field( wp_unslash( $post['sku'] ?? '' ) ) );
		$product->set_short_description( wp_kses_post( wp_unslash( $post['short_description'] ?? '' ) ) );
		$product->set_description( wp_kses_post( wp_unslash( $post['description'] ?? '' ) ) );
		$product->save();

		Flash::set( 'success', __( 'Conteúdo do produto atualizado.', 'clubesmk-painel' ) );
		return Router::url( 'produtos/' . $product->get_id() );
	}

	private static function product_update_image( array $post ): string {
		$product = self::require_product( $post );
		if ( ! $product ) {
			return Router::url( 'produtos' );
		}

		if ( empty( $_FILES['featured_image']['name'] ) ) {
			Flash::set( 'error', __( 'Nenhuma imagem selecionada.', 'clubesmk-painel' ) );
			return Router::url( 'produtos/' . $product->get_id() );
		}

		require_once ABSPATH . 'wp-admin/includes/image.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';

		$attachment_id = media_handle_upload( 'featured_image', $product->get_id() );
		if ( is_wp_error( $attachment_id ) ) {
			Flash::set( 'error', $attachment_id->get_error_message() );
			return Router::url( 'produtos/' . $product->get_id() );
		}

		set_post_thumbnail( $product->get_id(), $attachment_id );
		Flash::set( 'success', __( 'Imagem atualizada.', 'clubesmk-painel' ) );
		return Router::url( 'produtos/' . $product->get_id() );
	}

	private static function product_remove_image( array $post ): string {
		$product = self::require_product( $post );
		if ( ! $product ) {
			return Router::url( 'produtos' );
		}

		delete_post_thumbnail( $product->get_id() );
		Flash::set( 'success', __( 'Imagem removida.', 'clubesmk-painel' ) );
		return Router::url( 'produtos/' . $product->get_id() );
	}

	private static function product_update_terms( array $post ): string {
		$product = self::require_product( $post );
		if ( ! $product ) {
			return Router::url( 'produtos' );
		}

		// Categorias (IDs numéricos vindos de checkboxes)
		$cat_ids = isset( $post['categories'] ) && is_array( $post['categories'] )
			? array_map( 'intval', $post['categories'] )
			: [];
		$product->set_category_ids( $cat_ids );
		$product->save();

		// Tags (CSV de nomes — cria automaticamente se não existir)
		$tags_str = sanitize_text_field( wp_unslash( $post['tags'] ?? '' ) );
		$tag_names = $tags_str !== ''
			? array_filter( array_map( 'trim', explode( ',', $tags_str ) ) )
			: [];
		wp_set_object_terms( $product->get_id(), $tag_names, 'product_tag', false );

		Flash::set( 'success', __( 'Categorias e tags atualizadas.', 'clubesmk-painel' ) );
		return Router::url( 'produtos/' . $product->get_id() );
	}

	// =========================================================
	// Atributos e variações (variable products)
	// =========================================================

	private static function product_attribute_save( array $post ): string {
		$product = self::require_product( $post );
		if ( ! $product ) {
			return Router::url( 'produtos' );
		}

		$name = sanitize_text_field( wp_unslash( $post['attr_name'] ?? '' ) );
		$values_csv = sanitize_text_field( wp_unslash( $post['attr_values'] ?? '' ) );

		if ( $name === '' || $values_csv === '' ) {
			Flash::set( 'error', __( 'Informe nome e ao menos um valor.', 'clubesmk-painel' ) );
			return Router::url( 'produtos/' . $product->get_id() );
		}

		$values = array_values( array_filter( array_map( 'trim', explode( ',', $values_csv ) ) ) );
		if ( empty( $values ) ) {
			Flash::set( 'error', __( 'Informe ao menos um valor.', 'clubesmk-painel' ) );
			return Router::url( 'produtos/' . $product->get_id() );
		}

		$is_variation = ! empty( $post['for_variation'] );
		$is_visible   = ! empty( $post['attr_visible'] );

		$attrs = $product->get_attributes();
		$key   = sanitize_title( $name );

		// Se já existe atributo com mesmo nome, faz merge (substitui valores).
		$attr = $attrs[ $key ] ?? new \WC_Product_Attribute();
		$attr->set_id( 0 ); // 0 = custom (não-global)
		$attr->set_name( $name );
		$attr->set_options( $values );
		$attr->set_position( count( $attrs ) );
		$attr->set_visible( $is_visible );
		$attr->set_variation( $is_variation );

		$attrs[ $key ] = $attr;
		$product->set_attributes( $attrs );
		$product->save();

		Flash::set( 'success', __( 'Atributo salvo.', 'clubesmk-painel' ) );
		return Router::url( 'produtos/' . $product->get_id() );
	}

	private static function product_attribute_remove( array $post ): string {
		$product = self::require_product( $post );
		if ( ! $product ) {
			return Router::url( 'produtos' );
		}

		$key = sanitize_text_field( wp_unslash( $post['attr_key'] ?? '' ) );
		$attrs = $product->get_attributes();
		if ( isset( $attrs[ $key ] ) ) {
			unset( $attrs[ $key ] );
			$product->set_attributes( $attrs );
			$product->save();
			Flash::set( 'success', __( 'Atributo removido.', 'clubesmk-painel' ) );
		}

		return Router::url( 'produtos/' . $product->get_id() );
	}

	private static function product_variations_generate( array $post ): string {
		$product = self::require_product( $post );
		if ( ! $product || ! $product->is_type( 'variable' ) ) {
			Flash::set( 'error', __( 'Apenas produtos variáveis aceitam variações.', 'clubesmk-painel' ) );
			return Router::url( 'produtos/' . ( $product ? $product->get_id() : '' ) );
		}

		$attrs = $product->get_attributes();
		$variation_attrs = array_filter( $attrs, static fn( $a ) => $a->get_variation() );

		if ( empty( $variation_attrs ) ) {
			Flash::set( 'error', __( 'Marque ao menos um atributo como "usado pra variações".', 'clubesmk-painel' ) );
			return Router::url( 'produtos/' . $product->get_id() );
		}

		// Cartesian product de todas as opções dos atributos de variação.
		$combinations = [ [] ];
		foreach ( $variation_attrs as $attr ) {
			$key  = sanitize_title( $attr->get_name() );
			$next = [];
			foreach ( $combinations as $existing ) {
				foreach ( $attr->get_options() as $option ) {
					$next[] = $existing + [ $key => (string) $option ];
				}
			}
			$combinations = $next;
		}

		// Variações já existentes (pra não duplicar).
		$existing_combos = [];
		foreach ( $product->get_children() as $child_id ) {
			$child = wc_get_product( $child_id );
			if ( $child instanceof \WC_Product_Variation ) {
				$existing_combos[] = $child->get_attributes();
			}
		}

		$created = 0;
		foreach ( $combinations as $combo ) {
			$found = false;
			foreach ( $existing_combos as $ec ) {
				if ( $ec === $combo ) {
					$found = true;
					break;
				}
			}
			if ( $found ) {
				continue;
			}

			$variation = new \WC_Product_Variation();
			$variation->set_parent_id( $product->get_id() );
			$variation->set_attributes( $combo );
			$variation->set_status( 'publish' );
			$variation->save();
			$created++;
		}

		\WC_Product_Variable::sync( $product->get_id() );

		Flash::set( 'success', sprintf(
			/* translators: %d: count */
			_n( '%d nova variação criada.', '%d novas variações criadas.', $created, 'clubesmk-painel' ),
			$created
		) );

		return Router::url( 'produtos/' . $product->get_id() );
	}

	private static function product_variation_update( array $post ): string {
		$variation_id = (int) ( $post['variation_id'] ?? 0 );
		$variation    = wc_get_product( $variation_id );

		if ( ! $variation instanceof \WC_Product_Variation ) {
			Flash::set( 'error', __( 'Variação não encontrada.', 'clubesmk-painel' ) );
			return Router::url( 'produtos' );
		}

		$parent_id = $variation->get_parent_id();

		$regular = isset( $post['regular_price'] ) ? wc_format_decimal( wp_unslash( $post['regular_price'] ) ) : '';
		$sale    = isset( $post['sale_price'] ) ? wc_format_decimal( wp_unslash( $post['sale_price'] ) ) : '';
		$variation->set_regular_price( (string) $regular );
		$variation->set_sale_price( $sale !== '' ? (string) $sale : '' );

		$qty_raw = wp_unslash( $post['stock_qty'] ?? '' );
		if ( $qty_raw === '' ) {
			$variation->set_manage_stock( false );
		} else {
			$variation->set_manage_stock( true );
			$variation->set_stock_quantity( (int) $qty_raw );
			$variation->set_stock_status( (int) $qty_raw > 0 ? 'instock' : 'outofstock' );
		}

		$variation->set_sku( sanitize_text_field( wp_unslash( $post['sku'] ?? '' ) ) );
		$variation->save();

		\WC_Product_Variable::sync( $parent_id );

		Flash::set( 'success', __( 'Variação atualizada.', 'clubesmk-painel' ) );
		return Router::url( 'produtos/' . $parent_id );
	}

	private static function product_variation_remove( array $post ): string {
		$variation_id = (int) ( $post['variation_id'] ?? 0 );
		$variation    = wc_get_product( $variation_id );

		if ( ! $variation instanceof \WC_Product_Variation ) {
			Flash::set( 'error', __( 'Variação não encontrada.', 'clubesmk-painel' ) );
			return Router::url( 'produtos' );
		}

		$parent_id = $variation->get_parent_id();
		$variation->delete( true );
		\WC_Product_Variable::sync( $parent_id );

		Flash::set( 'success', __( 'Variação removida.', 'clubesmk-painel' ) );
		return Router::url( 'produtos/' . $parent_id );
	}

	private static function product_delete( array $post ): string {
		$product = self::require_product( $post );
		if ( ! $product ) {
			return Router::url( 'produtos' );
		}

		$product->delete( false ); // false = lixeira
		Flash::set( 'success', __( 'Produto movido para a lixeira.', 'clubesmk-painel' ) );
		return Router::url( 'produtos' );
	}

	private static function product_duplicate( array $post ): string {
		$product_id = (int) ( $post['product_id'] ?? 0 );
		$product    = Data::get_product( $product_id );

		if ( ! $product ) {
			Flash::set( 'error', __( 'Produto não encontrado.', 'clubesmk-painel' ) );
			return Router::url( 'produtos' );
		}

		if ( ! class_exists( '\\WC_Admin_Duplicate_Product' ) ) {
			require_once WC_ABSPATH . 'includes/admin/class-wc-admin-duplicate-product.php';
		}

		$duplicator = new \WC_Admin_Duplicate_Product();
		$dupe       = $duplicator->product_duplicate( $product );

		Flash::set( 'success', __( 'Produto duplicado.', 'clubesmk-painel' ) );
		return Router::url( 'produtos/' . $dupe->get_id() );
	}

	// =========================================================
	// Cupons
	// =========================================================

	private static function coupon_save( array $post ): string {
		$coupon_id = (int) ( $post['coupon_id'] ?? 0 );
		$code      = strtolower( sanitize_text_field( wp_unslash( $post['code'] ?? '' ) ) );

		if ( $code === '' ) {
			Flash::set( 'error', __( 'O código do cupom é obrigatório.', 'clubesmk-painel' ) );
			return Router::url( 'cupons/' . ( $coupon_id ?: 'novo' ) );
		}

		$coupon = $coupon_id ? new \WC_Coupon( $coupon_id ) : new \WC_Coupon();
		$coupon->set_code( $code );
		$coupon->set_discount_type( sanitize_key( wp_unslash( $post['discount_type'] ?? 'percent' ) ) );
		$coupon->set_amount( wc_format_decimal( wp_unslash( $post['amount'] ?? '0' ) ) );
		$coupon->set_description( sanitize_textarea_field( wp_unslash( $post['description'] ?? '' ) ) );

		$expiry = sanitize_text_field( wp_unslash( $post['expiry_date'] ?? '' ) );
		$coupon->set_date_expires( $expiry !== '' ? $expiry : null );

		$usage_limit = wp_unslash( $post['usage_limit'] ?? '' );
		$coupon->set_usage_limit( $usage_limit !== '' ? (int) $usage_limit : null );

		$min_amount = wp_unslash( $post['minimum_amount'] ?? '' );
		$coupon->set_minimum_amount( $min_amount !== '' ? (string) wc_format_decimal( $min_amount ) : '' );

		$coupon->set_individual_use( ! empty( $post['individual_use'] ) );
		$coupon->set_free_shipping( ! empty( $post['free_shipping'] ) );

		$saved_id = $coupon->save();

		Flash::set( 'success', $coupon_id ? __( 'Cupom atualizado.', 'clubesmk-painel' ) : __( 'Cupom criado.', 'clubesmk-painel' ) );
		return Router::url( 'cupons/' . $saved_id );
	}

	private static function coupon_delete( array $post ): string {
		$coupon_id = (int) ( $post['coupon_id'] ?? 0 );
		if ( $coupon_id ) {
			wp_delete_post( $coupon_id, true );
			Flash::set( 'success', __( 'Cupom excluído.', 'clubesmk-painel' ) );
		}
		return Router::url( 'cupons' );
	}

	// =========================================================
	// Categorias
	// =========================================================

	private static function category_save( array $post ): string {
		$term_id = (int) ( $post['term_id'] ?? 0 );
		$name    = sanitize_text_field( wp_unslash( $post['name'] ?? '' ) );
		$slug    = sanitize_title( wp_unslash( $post['slug'] ?? '' ) );
		$desc    = sanitize_textarea_field( wp_unslash( $post['description'] ?? '' ) );
		$parent  = (int) ( $post['parent'] ?? 0 );

		if ( $name === '' ) {
			Flash::set( 'error', __( 'O nome é obrigatório.', 'clubesmk-painel' ) );
			return Router::url( 'categorias' );
		}

		$args = [
			'description' => $desc,
			'parent'      => $parent,
		];
		if ( $slug !== '' ) {
			$args['slug'] = $slug;
		}

		if ( $term_id > 0 ) {
			$args['name'] = $name;
			$result = wp_update_term( $term_id, 'product_cat', $args );
		} else {
			$result = wp_insert_term( $name, 'product_cat', $args );
		}

		if ( is_wp_error( $result ) ) {
			Flash::set( 'error', $result->get_error_message() );
		} else {
			Flash::set( 'success', $term_id ? __( 'Categoria atualizada.', 'clubesmk-painel' ) : __( 'Categoria criada.', 'clubesmk-painel' ) );
		}

		return Router::url( 'categorias' );
	}

	private static function category_delete( array $post ): string {
		$term_id = (int) ( $post['term_id'] ?? 0 );
		if ( $term_id > 0 ) {
			wp_delete_term( $term_id, 'product_cat' );
			Flash::set( 'success', __( 'Categoria excluída.', 'clubesmk-painel' ) );
		}
		return Router::url( 'categorias' );
	}

	// =========================================================
	// Estoque
	// =========================================================

	private static function stock_bulk_update( array $post ): string {
		$updates = isset( $post['stock'] ) && is_array( $post['stock'] ) ? $post['stock'] : [];
		$count   = 0;

		foreach ( $updates as $product_id => $qty_raw ) {
			$product = Data::get_product( (int) $product_id );
			if ( ! $product ) {
				continue;
			}
			$qty = trim( (string) $qty_raw );
			if ( $qty === '' ) {
				continue;
			}
			$product->set_manage_stock( true );
			$product->set_stock_quantity( (int) $qty );
			$product->set_stock_status( (int) $qty > 0 ? 'instock' : 'outofstock' );
			$product->save();
			$count++;
		}

		Flash::set( 'success', sprintf(
			/* translators: %d: count */
			_n( '%d produto atualizado.', '%d produtos atualizados.', $count, 'clubesmk-painel' ),
			$count
		) );

		$filter = isset( $post['_filter'] ) ? sanitize_key( wp_unslash( $post['_filter'] ) ) : '';
		return Router::url( 'estoque' ) . ( $filter !== '' ? '?filter=' . $filter : '' );
	}

	// =========================================================
	// Avaliações
	// =========================================================

	private static function review_moderate( array $post ): string {
		$comment_id = (int) ( $post['comment_id'] ?? 0 );
		$op         = sanitize_key( wp_unslash( $post['op'] ?? '' ) );

		if ( $comment_id <= 0 ) {
			return Router::url( 'avaliacoes' );
		}

		switch ( $op ) {
			case 'approve':
				wp_set_comment_status( $comment_id, 'approve' );
				Flash::set( 'success', __( 'Avaliação aprovada.', 'clubesmk-painel' ) );
				break;
			case 'unapprove':
				wp_set_comment_status( $comment_id, 'hold' );
				Flash::set( 'success', __( 'Avaliação retida.', 'clubesmk-painel' ) );
				break;
			case 'spam':
				wp_set_comment_status( $comment_id, 'spam' );
				Flash::set( 'success', __( 'Marcada como spam.', 'clubesmk-painel' ) );
				break;
			case 'trash':
				wp_delete_comment( $comment_id, true );
				Flash::set( 'success', __( 'Avaliação excluída.', 'clubesmk-painel' ) );
				break;
		}

		return Router::url( 'avaliacoes' );
	}

	// =========================================================
	// Cliente
	// =========================================================

	private static function customer_update( array $post ): string {
		$user_id = (int) ( $post['user_id'] ?? 0 );
		$user    = get_user_by( 'id', $user_id );
		if ( ! $user instanceof \WP_User ) {
			Flash::set( 'error', __( 'Cliente não encontrado.', 'clubesmk-painel' ) );
			return Router::url( 'clientes' );
		}

		$first = sanitize_text_field( wp_unslash( $post['first_name'] ?? '' ) );
		$last  = sanitize_text_field( wp_unslash( $post['last_name'] ?? '' ) );
		$email = sanitize_email( wp_unslash( $post['user_email'] ?? '' ) );

		$update_args = [ 'ID' => $user_id ];
		if ( $first !== '' ) {
			$update_args['first_name'] = $first;
		}
		if ( $last !== '' ) {
			$update_args['last_name'] = $last;
		}
		$display = trim( $first . ' ' . $last );
		if ( $display !== '' ) {
			$update_args['display_name'] = $display;
		}
		if ( $email !== '' && is_email( $email ) ) {
			$update_args['user_email'] = $email;
		}

		$result = wp_update_user( $update_args );
		if ( is_wp_error( $result ) ) {
			Flash::set( 'error', $result->get_error_message() );
			return Router::url( 'clientes/' . $user_id );
		}

		// Billing meta
		$billing_meta_keys = [ 'first_name', 'last_name', 'email', 'phone', 'address_1', 'address_2', 'city', 'state', 'postcode' ];
		foreach ( $billing_meta_keys as $k ) {
			$post_key = 'billing_' . $k;
			if ( isset( $post[ $post_key ] ) ) {
				update_user_meta( $user_id, $post_key, sanitize_text_field( wp_unslash( $post[ $post_key ] ) ) );
			}
		}

		// Shipping meta
		$shipping_meta_keys = [ 'first_name', 'last_name', 'address_1', 'address_2', 'city', 'state', 'postcode' ];
		foreach ( $shipping_meta_keys as $k ) {
			$post_key = 'shipping_' . $k;
			if ( isset( $post[ $post_key ] ) ) {
				update_user_meta( $user_id, $post_key, sanitize_text_field( wp_unslash( $post[ $post_key ] ) ) );
			}
		}

		Flash::set( 'success', __( 'Cliente atualizado.', 'clubesmk-painel' ) );
		return Router::url( 'clientes/' . $user_id );
	}

	/**
	 * Helper pra views renderizarem nonce + action hidden inputs.
	 */
	public static function form_fields( string $action ): string {
		$nonce = wp_create_nonce( 'csk_' . $action );
		return '<input type="hidden" name="csk_action" value="' . esc_attr( $action ) . '">'
			. '<input type="hidden" name="csk_nonce" value="' . esc_attr( $nonce ) . '">';
	}
}
