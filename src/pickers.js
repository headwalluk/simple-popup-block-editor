/**
 * Search/select pickers for the "Specific content" (posts) and "Taxonomy term"
 * rule types. Each keeps a list of selected IDs and shows removable chips.
 */

import { ComboboxControl, Button, BaseControl, Flex, FlexItem } from '@wordpress/components';
import { useState } from '@wordpress/element';
import { useSelect } from '@wordpress/data';
import { store as coreStore } from '@wordpress/core-data';
import { decodeEntities } from '@wordpress/html-entities';
import { __ } from '@wordpress/i18n';

/**
 * Pick specific posts of a given post type by title search.
 *
 * @param {Object}   props
 * @param {string}   props.postType Post type slug to search within.
 * @param {number[]} props.ids      Selected post IDs.
 * @param {Function} props.onChange Called with the new ID array.
 */
export function PostPicker( { postType, ids, onChange } ) {
	const [ search, setSearch ] = useState( '' );

	const suggestions = useSelect( ( select ) => {
		if ( ! postType || search.length < 2 ) {
			return [];
		}
		return select( coreStore ).getEntityRecords( 'postType', postType, {
			search,
			per_page: 20,
			_fields: 'id,title',
		} ) || [];
	}, [ postType, search ] );

	const selected = useSelect( ( select ) => {
		if ( ! postType || ! ids.length ) {
			return [];
		}
		return select( coreStore ).getEntityRecords( 'postType', postType, {
			include: ids,
			per_page: ids.length,
			_fields: 'id,title',
		} ) || [];
	}, [ postType, JSON.stringify( ids ) ] );

	const options = suggestions
		.filter( ( post ) => ! ids.includes( post.id ) )
		.map( ( post ) => ( {
			value: String( post.id ),
			label: decodeEntities( post.title?.rendered || '#' + post.id ),
		} ) );

	const addId = ( value ) => {
		const id = parseInt( value, 10 );
		if ( id && ! ids.includes( id ) ) {
			onChange( [ ...ids, id ] );
		}
		setSearch( '' );
	};
	const removeId = ( id ) => onChange( ids.filter( ( existing ) => existing !== id ) );
	const titleFor = ( id ) => {
		const record = selected.find( ( post ) => post.id === id );
		return record ? decodeEntities( record.title?.rendered || '#' + id ) : '#' + id;
	};

	return (
		<BaseControl __nextHasNoMarginBottom label={ __( 'Items', 'simple-popup-block-editor' ) }>
			<ComboboxControl
				value={ null }
				options={ options }
				onFilterValueChange={ setSearch }
				onChange={ addId }
				allowReset={ false }
				placeholder={ __( 'Search…', 'simple-popup-block-editor' ) }
				__next40pxDefaultSize
			/>
			{ ids.map( ( id ) => (
				<Flex key={ id } justify="space-between" style={ { marginTop: 4 } }>
					<FlexItem>{ titleFor( id ) }</FlexItem>
					<FlexItem>
						<Button size="small" variant="tertiary" isDestructive onClick={ () => removeId( id ) }>
							{ __( 'Remove', 'simple-popup-block-editor' ) }
						</Button>
					</FlexItem>
				</Flex>
			) ) }
		</BaseControl>
	);
}

/**
 * Pick terms from a taxonomy.
 *
 * @param {Object}   props
 * @param {string}   props.taxonomy Taxonomy slug.
 * @param {number[]} props.terms    Selected term IDs.
 * @param {Function} props.onChange Called with the new term-ID array.
 */
export function TermPicker( { taxonomy, terms, onChange } ) {
	const records = useSelect( ( select ) => {
		if ( ! taxonomy ) {
			return [];
		}
		return select( coreStore ).getEntityRecords( 'taxonomy', taxonomy, {
			per_page: 100,
			_fields: 'id,name',
		} ) || [];
	}, [ taxonomy ] );

	const options = records
		.filter( ( term ) => ! terms.includes( term.id ) )
		.map( ( term ) => ( { value: String( term.id ), label: decodeEntities( term.name ) } ) );

	const addTerm = ( value ) => {
		const id = parseInt( value, 10 );
		if ( id && ! terms.includes( id ) ) {
			onChange( [ ...terms, id ] );
		}
	};
	const removeTerm = ( id ) => onChange( terms.filter( ( existing ) => existing !== id ) );
	const nameFor = ( id ) => {
		const record = records.find( ( term ) => term.id === id );
		return record ? decodeEntities( record.name ) : '#' + id;
	};

	return (
		<BaseControl __nextHasNoMarginBottom label={ __( 'Terms', 'simple-popup-block-editor' ) }>
			<ComboboxControl
				value={ null }
				options={ options }
				onChange={ addTerm }
				allowReset={ false }
				placeholder={ __( 'Select terms…', 'simple-popup-block-editor' ) }
				__next40pxDefaultSize
			/>
			{ terms.map( ( id ) => (
				<Flex key={ id } justify="space-between" style={ { marginTop: 4 } }>
					<FlexItem>{ nameFor( id ) }</FlexItem>
					<FlexItem>
						<Button size="small" variant="tertiary" isDestructive onClick={ () => removeTerm( id ) }>
							{ __( 'Remove', 'simple-popup-block-editor' ) }
						</Button>
					</FlexItem>
				</Flex>
			) ) }
		</BaseControl>
	);
}
