/**
 * Assembles the two document-setting panels: "Popup" (behaviour) and
 * "Display Conditions" (audience + include/exclude rules).
 */

import { PluginDocumentSettingPanel as EditorPanel } from '@wordpress/editor';
import { PluginDocumentSettingPanel as EditPostPanel } from '@wordpress/edit-post';
import { ToggleControl, SelectControl, TextControl, RadioControl } from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import { useMeta } from './store';
import { META, TRIGGER, FREQ, RULE } from './constants';
import RuleSet from './rules';
import AudienceControl from './audience';
import CampaignControl from './campaign';

// PluginDocumentSettingPanel moved from @wordpress/edit-post to
// @wordpress/editor (WP 6.6+). Prefer the modern location; fall back for older.
const PluginDocumentSettingPanel = EditorPanel || EditPostPanel;

export default function PopupPanels() {
	const [ meta, setMeta ] = useMeta();

	const trigger = meta[ META.TRIGGER ] || TRIGGER.DELAY;
	const include = Array.isArray( meta[ META.INCLUDE_RULES ] ) ? meta[ META.INCLUDE_RULES ] : [];
	const exclude = Array.isArray( meta[ META.EXCLUDE_RULES ] ) ? meta[ META.EXCLUDE_RULES ] : [];
	const showOn = include.length ? 'specific' : 'entire';

	const triggerValueLabel = trigger === TRIGGER.SCROLL
		? __( 'Scroll depth (%)', 'simple-popup-block-editor' )
		: __( 'Delay (seconds)', 'simple-popup-block-editor' );

	const onShowOnChange = ( value ) => {
		if ( value === 'entire' ) {
			setMeta( META.INCLUDE_RULES, [] );
		} else if ( ! include.length ) {
			setMeta( META.INCLUDE_RULES, [ { type: RULE.POST_TYPE, post_type: 'post' } ] );
		}
	};

	return (
		<>
			<PluginDocumentSettingPanel name="hw-popup-main" title={ __( 'Popup', 'simple-popup-block-editor' ) }>
				<ToggleControl
					label={ __( 'Active', 'simple-popup-block-editor' ) }
					help={ __( 'Multiple popups can be active at once; conditions decide where each shows.', 'simple-popup-block-editor' ) }
					checked={ !! meta[ META.ACTIVE ] }
					onChange={ ( value ) => setMeta( META.ACTIVE, value ) }
					__nextHasNoMarginBottom
				/>
				<SelectControl
					label={ __( 'Trigger', 'simple-popup-block-editor' ) }
					value={ trigger }
					options={ [
						{ value: TRIGGER.DELAY, label: __( 'Time delay', 'simple-popup-block-editor' ) },
						{ value: TRIGGER.EXIT_INTENT, label: __( 'Exit intent (desktop)', 'simple-popup-block-editor' ) },
						{ value: TRIGGER.SCROLL, label: __( 'Scroll depth', 'simple-popup-block-editor' ) },
					] }
					onChange={ ( value ) => setMeta( META.TRIGGER, value ) }
					__nextHasNoMarginBottom
				/>
				{ trigger !== TRIGGER.EXIT_INTENT && (
					<TextControl
						type="number"
						label={ triggerValueLabel }
						value={ String( meta[ META.TRIGGER_VALUE ] ?? '' ) }
						min={ 0 }
						onChange={ ( value ) => setMeta( META.TRIGGER_VALUE, parseInt( value, 10 ) || 0 ) }
						__nextHasNoMarginBottom
					/>
				) }
				<SelectControl
					label={ __( 'Frequency', 'simple-popup-block-editor' ) }
					value={ meta[ META.FREQUENCY ] || FREQ.ONCE_DISMISSED }
					options={ [
						{ value: FREQ.ONCE_DISMISSED, label: __( 'Once until dismissed', 'simple-popup-block-editor' ) },
						{ value: FREQ.EVERY_LOAD, label: __( 'Every page load', 'simple-popup-block-editor' ) },
					] }
					onChange={ ( value ) => setMeta( META.FREQUENCY, value ) }
					__nextHasNoMarginBottom
				/>
				<ToggleControl
					label={ __( 'Dismiss on backdrop click', 'simple-popup-block-editor' ) }
					checked={ meta[ META.BACKDROP ] !== false }
					onChange={ ( value ) => setMeta( META.BACKDROP, value ) }
					__nextHasNoMarginBottom
				/>
				<CampaignControl meta={ meta } setMeta={ setMeta } />
			</PluginDocumentSettingPanel>

			<PluginDocumentSettingPanel name="hw-popup-conditions" title={ __( 'Display Conditions', 'simple-popup-block-editor' ) }>
				<AudienceControl meta={ meta } setMeta={ setMeta } />
				<RadioControl
					label={ __( 'Show on', 'simple-popup-block-editor' ) }
					selected={ showOn }
					options={ [
						{ value: 'entire', label: __( 'Entire site', 'simple-popup-block-editor' ) },
						{ value: 'specific', label: __( 'Specific conditions', 'simple-popup-block-editor' ) },
					] }
					onChange={ onShowOnChange }
				/>
				{ showOn === 'specific' && (
					<RuleSet
						title={ __( 'Include — show when any of these match', 'simple-popup-block-editor' ) }
						rules={ include }
						onChange={ ( rules ) => setMeta( META.INCLUDE_RULES, rules ) }
					/>
				) }
				<RuleSet
					title={ __( 'Exclude — never show when any of these match', 'simple-popup-block-editor' ) }
					rules={ exclude }
					onChange={ ( rules ) => setMeta( META.EXCLUDE_RULES, rules ) }
				/>
			</PluginDocumentSettingPanel>
		</>
	);
}
