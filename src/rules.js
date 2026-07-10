/**
 * The include/exclude condition rule builder.
 *
 * A RuleSet renders a list of RuleRows plus an "Add condition" button. Each
 * RuleRow is a condition-type selector that reveals the params for that type.
 * The rule shapes match the PHP sanitizer in class-popup-controller.php.
 */

import { Button, SelectControl, ToggleControl, Card, CardBody } from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import { RULE, WOO } from './constants';
import { usePostTypes, useTaxonomies } from './store';
import { PostPicker, TermPicker } from './pickers';

const TYPE_OPTIONS = [
	{ value: RULE.ENTIRE_SITE, label: __( 'Entire site', 'simple-popup-block-editor' ) },
	{ value: RULE.FRONT_PAGE, label: __( 'Front page', 'simple-popup-block-editor' ) },
	{ value: RULE.POST_TYPE, label: __( 'All of a post type', 'simple-popup-block-editor' ) },
	{ value: RULE.SINGULAR, label: __( 'Specific content', 'simple-popup-block-editor' ) },
	{ value: RULE.TAXONOMY, label: __( 'Taxonomy term', 'simple-popup-block-editor' ) },
	{ value: RULE.WOO, label: __( 'WooCommerce', 'simple-popup-block-editor' ) },
];

/**
 * Default params when a rule's type changes.
 *
 * @param {string} type Rule type.
 * @return {Object} Fresh rule object.
 */
function defaultsForType( type ) {
	switch ( type ) {
		case RULE.POST_TYPE:
			return { type, post_type: 'post' };
		case RULE.SINGULAR:
			return { type, post_type: 'post', ids: [] };
		case RULE.TAXONOMY:
			return { type, taxonomy: '', terms: [], include_children: false };
		case RULE.WOO:
			return { type, target: WOO.CHECKOUT };
		default:
			return { type };
	}
}

function RuleRow( { rule, onChange, onRemove } ) {
	const postTypes = usePostTypes();
	const taxonomies = useTaxonomies();
	const set = ( patch ) => onChange( { ...rule, ...patch } );
	const postTypeOptions = postTypes.map( ( type ) => ( { value: type.slug, label: type.name } ) );

	return (
		<Card size="small" style={ { marginBottom: 8 } }>
			<CardBody>
				<SelectControl
					label={ __( 'Condition', 'simple-popup-block-editor' ) }
					value={ rule.type }
					options={ TYPE_OPTIONS }
					onChange={ ( type ) => onChange( defaultsForType( type ) ) }
					__nextHasNoMarginBottom
				/>

				{ rule.type === RULE.POST_TYPE && (
					<SelectControl
						label={ __( 'Post type', 'simple-popup-block-editor' ) }
						value={ rule.post_type }
						options={ postTypeOptions }
						onChange={ ( value ) => set( { post_type: value } ) }
						__nextHasNoMarginBottom
					/>
				) }

				{ rule.type === RULE.SINGULAR && (
					<>
						<SelectControl
							label={ __( 'Post type', 'simple-popup-block-editor' ) }
							value={ rule.post_type || 'post' }
							options={ postTypeOptions }
							onChange={ ( value ) => set( { post_type: value, ids: [] } ) }
							__nextHasNoMarginBottom
						/>
						<PostPicker
							postType={ rule.post_type || 'post' }
							ids={ rule.ids || [] }
							onChange={ ( ids ) => set( { ids } ) }
						/>
					</>
				) }

				{ rule.type === RULE.TAXONOMY && (
					<>
						<SelectControl
							label={ __( 'Taxonomy', 'simple-popup-block-editor' ) }
							value={ rule.taxonomy }
							options={ [ { value: '', label: __( 'Select…', 'simple-popup-block-editor' ) } ].concat(
								taxonomies.map( ( tax ) => ( { value: tax.slug, label: tax.name } ) )
							) }
							onChange={ ( value ) => set( { taxonomy: value, terms: [] } ) }
							__nextHasNoMarginBottom
						/>
						{ rule.taxonomy && (
							<TermPicker
								taxonomy={ rule.taxonomy }
								terms={ rule.terms || [] }
								onChange={ ( terms ) => set( { terms } ) }
							/>
						) }
						<ToggleControl
							label={ __( 'Include child terms', 'simple-popup-block-editor' ) }
							checked={ !! rule.include_children }
							onChange={ ( value ) => set( { include_children: value } ) }
							__nextHasNoMarginBottom
						/>
					</>
				) }

				{ rule.type === RULE.WOO && (
					<SelectControl
						label={ __( 'WooCommerce page', 'simple-popup-block-editor' ) }
						value={ rule.target }
						options={ [
							{ value: WOO.CART, label: __( 'Cart', 'simple-popup-block-editor' ) },
							{ value: WOO.CHECKOUT, label: __( 'Checkout', 'simple-popup-block-editor' ) },
							{ value: WOO.ACCOUNT, label: __( 'My Account', 'simple-popup-block-editor' ) },
						] }
						onChange={ ( value ) => set( { target: value } ) }
						__nextHasNoMarginBottom
					/>
				) }

				<Button size="small" variant="tertiary" isDestructive onClick={ onRemove }>
					{ __( 'Remove condition', 'simple-popup-block-editor' ) }
				</Button>
			</CardBody>
		</Card>
	);
}

/**
 * A full include or exclude rule set.
 *
 * @param {Object}   props
 * @param {string}   props.title    Heading above the rows.
 * @param {Array}    props.rules    Current rule objects.
 * @param {Function} props.onChange Called with the new rules array.
 */
export default function RuleSet( { title, rules, onChange } ) {
	const add = () => onChange( [ ...rules, defaultsForType( RULE.POST_TYPE ) ] );
	const update = ( index, rule ) => onChange( rules.map( ( existing, idx ) => ( idx === index ? rule : existing ) ) );
	const remove = ( index ) => onChange( rules.filter( ( existing, idx ) => idx !== index ) );

	return (
		<div style={ { marginTop: 12 } }>
			<p style={ { fontWeight: 600 } }>{ title }</p>
			{ rules.map( ( rule, index ) => (
				<RuleRow
					key={ index }
					rule={ rule }
					onChange={ ( next ) => update( index, next ) }
					onRemove={ () => remove( index ) }
				/>
			) ) }
			<Button variant="secondary" onClick={ add }>
				{ __( 'Add condition', 'simple-popup-block-editor' ) }
			</Button>
		</div>
	);
}
