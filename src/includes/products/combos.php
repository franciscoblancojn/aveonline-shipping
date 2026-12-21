<?php

function AVSHME_combo_child_keys()
{
    return array('wooco_parent_id', 'wooco_parent_key', 'woosb_parent_id', 'woosb_parent_key');
}

function AVSHME_cart_item_is_combo_child($cart_item)
{
    $es_hijo = false;
    foreach (AVSHME_combo_child_keys() as $key) {
        if (!empty($cart_item[$key])) {
            $es_hijo = true;
            break;
        }
    }
    return (bool) apply_filters('AVSHME_cart_item_is_combo_child', $es_hijo, $cart_item);
}

function AVSHME_order_item_is_combo_child($item)
{
    $es_hijo = false;
    foreach (AVSHME_combo_child_keys() as $key) {
        if (!empty($item->get_meta('_' . $key)) || !empty($item->get_meta($key))) {
            $es_hijo = true;
            break;
        }
    }
    return (bool) apply_filters('AVSHME_order_item_is_combo_child', $es_hijo, $item);
}

function AVSHME_get_group_exclude_ids($product_ids)
{
    $ignorar = array();
    foreach ((array) $product_ids as $product_id) {
        $valor = get_post_meta($product_id, '_product_group_exclude', true);
        foreach (explode(',', (string) $valor) as $id) {
            $id = trim($id);
            if ($id !== '') {
                $ignorar[] = (int) $id;
            }
        }
    }
    return array_values(array_unique($ignorar));
}
