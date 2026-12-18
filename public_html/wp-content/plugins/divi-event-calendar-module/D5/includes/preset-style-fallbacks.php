<?php
/**
 * Shared helpers so instance layout fallbacks do not override module-preset CSS.
 *
 * @package DiviEventCalendarModule
 */

if ( ! defined( 'ABSPATH' ) ) {
	die( 'Direct access forbidden.' );
}

/**
 * Whether layout fallback CSS should print for this style pass.
 *
 * Preset CSS is generated with styleGroup preset|presetGroup|presetNested and
 * preset attrs. Instance CSS uses the module order class; emitting defaults
 * there after a custom module or group preset is applied overrides the preset.
 *
 * @param array $args  Style args from Divi Module::module_styles().
 * @param array $attrs Module attrs (may include modulePreset / groupPreset).
 * @return bool
 */
function decm_should_emit_layout_fallbacks( array $args, array $attrs ): bool {
	$style_group = $args['styleGroup'] ?? 'module';
	$emit        = true;
	$reason      = 'default-emit';

	if ( in_array( $style_group, array( 'preset', 'presetGroup', 'presetNested' ), true ) ) {
		$emit   = true;
		$reason = 'preset-style-group';
	} elseif ( class_exists( '\ET\Builder\Packages\ModuleUtils\ModuleUtils' ) ) {
		$module_utils = '\ET\Builder\Packages\ModuleUtils\ModuleUtils';
		if ( $module_utils::has_active_module_preset_assignment( $attrs['modulePreset'] ?? null ) ) {
			$emit   = false;
			$reason = 'active-module-preset';
		} elseif (
			isset( $attrs['groupPreset'] )
			&& is_array( $attrs['groupPreset'] )
			&& $module_utils::has_active_group_preset_assignment( $attrs['groupPreset'] )
		) {
			$emit   = false;
			$reason = 'active-group-preset';
		}
	}

	if ( $emit && 'preset-style-group' !== $reason && 'active-module-preset' !== $reason && 'active-group-preset' !== $reason ) {
		$preset = $attrs['modulePreset'] ?? '';
		if ( is_array( $preset ) ) {
			$ids = array_filter(
				array_map( 'strval', $preset ),
				static function ( $id ) {
					$id = trim( $id );
					return '' !== $id && 'default' !== $id && '_initial' !== $id;
				}
			);
			if ( ! empty( $ids ) ) {
				$emit   = false;
				$reason = 'manual-module-preset-ids';
			}
		} elseif ( is_string( $preset ) ) {
			$preset = trim( $preset );
			if ( '' !== $preset && 'default' !== $preset && '_initial' !== $preset ) {
				$emit   = false;
				$reason = 'manual-module-preset-string';
			}
		}
	}

	if ( $emit && 'default-emit' === $reason ) {
		if ( ! empty( $attrs['groupPreset'] ) && is_array( $attrs['groupPreset'] ) ) {
			foreach ( $attrs['groupPreset'] as $group_item ) {
				if ( ! is_array( $group_item ) ) {
					continue;
				}
				$preset_id = $group_item['presetId'] ?? '';
				if ( is_array( $preset_id ) ) {
					foreach ( $preset_id as $id ) {
						$id = is_string( $id ) ? trim( $id ) : '';
						if ( '' !== $id && 'default' !== $id && '_initial' !== $id ) {
							$emit   = false;
							$reason = 'manual-group-preset';
							break 2;
						}
					}
				} elseif ( is_string( $preset_id ) ) {
					$id = trim( $preset_id );
					if ( '' !== $id && 'default' !== $id && '_initial' !== $id ) {
						$emit   = false;
						$reason = 'manual-group-preset';
						break;
					}
				}
			}
		}
	}

	return $emit;
}

/**
 * Whether this attr should print CSS on this style pass.
 *
 * Cascade: module defaults < preset CSS < instance (without-preset) overrides.
 * - Preset pass: always emit so .preset-- CSS is complete.
 * - Instance custom value: always emit so it wins over the preset.
 * - Instance default value with a preset assigned: skip so the preset can apply.
 *
 * @param bool  $is_default_value Whether the attr still matches the module default.
 * @param array $args             Style args from Divi Module::module_styles().
 * @param array $attrs            Module attrs (may include modulePreset / groupPreset).
 * @return bool
 */
function decm_should_emit_attr_css( $is_default_value, array $args, array $attrs ): bool {
	$style_group = $args['styleGroup'] ?? 'module';

	if ( in_array( $style_group, array( 'preset', 'presetGroup', 'presetNested' ), true ) ) {
		return true;
	}

	if ( ! $is_default_value ) {
		return true;
	}

	return decm_should_emit_layout_fallbacks( $args, $attrs );
}

/**
 * Attrs for the Events Feed module preset assigned to this instance (or the default preset).
 *
 * Used so PHP FE markup (stack/label icons) can match VB, which merges preset content attrs.
 *
 * @param array $attrs Module attrs (may include modulePreset).
 * @return array Preset attrs or empty array.
 */
function decm_event_display_get_assigned_preset_attrs( array $attrs ): array {
	static $presets_cache = null;

	if ( null === $presets_cache ) {
		$presets_cache = get_option( 'et_divi_builder_global_presets_d5', array() );
		if ( ! is_array( $presets_cache ) ) {
			$presets_cache = array();
		}
	}

	$module_presets = $presets_cache['module']['decm/event-display'] ?? null;
	if ( ! is_array( $module_presets ) || empty( $module_presets['items'] ) || ! is_array( $module_presets['items'] ) ) {
		return array();
	}

	$preset_id = '';
	$raw       = $attrs['modulePreset'] ?? null;
	if ( is_array( $raw ) ) {
		foreach ( $raw as $id ) {
			$id = is_string( $id ) ? trim( $id ) : '';
			if ( '' !== $id && 'default' !== $id && '_initial' !== $id ) {
				$preset_id = $id;
				break;
			}
		}
	} elseif ( is_string( $raw ) ) {
		$id = trim( $raw );
		if ( '' !== $id && 'default' !== $id && '_initial' !== $id ) {
			$preset_id = $id;
		}
	}

	if ( '' === $preset_id ) {
		$preset_id = isset( $module_presets['default'] ) ? (string) $module_presets['default'] : '';
	}

	if ( '' === $preset_id || empty( $module_presets['items'][ $preset_id ] ) || ! is_array( $module_presets['items'][ $preset_id ] ) ) {
		return array();
	}

	$item_attrs = $module_presets['items'][ $preset_id ]['attrs'] ?? array();
	return is_array( $item_attrs ) ? $item_attrs : array();
}

/**
 * Resolve an innerContent desktop value from instance attrs, else assigned preset, else fallback.
 *
 * Divi merges module.json defaults into $attrs before render, so a missing saved key
 * still looks like the default (e.g. stack_lable_icon=off). When that matches
 * $module_default and the assigned preset defines a different value, prefer the
 * preset — same cascade VB uses for content attrs.
 *
 * @param array       $attrs          Module attrs.
 * @param string      $attr_name      Attribute name (e.g. stack_lable_icon).
 * @param string      $fallback       Fallback when neither instance nor preset sets it.
 * @param string|null $module_default module.json default; null skips preset-vs-default logic.
 * @return string
 */
function decm_event_display_resolve_content_attr( array $attrs, $attr_name, $fallback = '', $module_default = null ) {
	$instance = null;
	if ( isset( $attrs[ $attr_name ]['innerContent']['desktop']['value'] )
		&& is_string( $attrs[ $attr_name ]['innerContent']['desktop']['value'] )
	) {
		$instance = $attrs[ $attr_name ]['innerContent']['desktop']['value'];
	}

	$preset_attrs = decm_event_display_get_assigned_preset_attrs( $attrs );
	$from_preset  = null;
	if ( isset( $preset_attrs[ $attr_name ]['innerContent']['desktop']['value'] )
		&& is_string( $preset_attrs[ $attr_name ]['innerContent']['desktop']['value'] )
		&& '' !== $preset_attrs[ $attr_name ]['innerContent']['desktop']['value']
	) {
		$from_preset = $preset_attrs[ $attr_name ]['innerContent']['desktop']['value'];
	}

	// Preset wins when instance is empty or only the module.json default.
	if ( null !== $from_preset ) {
		if ( null === $instance || '' === $instance ) {
			return $from_preset;
		}
		if ( null !== $module_default && $instance === $module_default && $from_preset !== $module_default ) {
			return $from_preset;
		}
	}

	if ( null !== $instance && '' !== $instance ) {
		return $instance;
	}

	return $fallback;
}
