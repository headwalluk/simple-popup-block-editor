/**
 * Data hooks: edited post meta, and the post-type / taxonomy lists used by the
 * condition rule builder.
 */

import { useSelect, useDispatch } from '@wordpress/data';
import { store as editorStore } from '@wordpress/editor';
import { store as coreStore } from '@wordpress/core-data';
import { POST_TYPE } from './constants';

/**
 * Read the edited post meta and get a setter that merges a single key.
 *
 * @return {[Object, Function]} [ meta, setMeta ]
 */
export function useMeta() {
	const meta = useSelect(
		( select ) => select( editorStore ).getEditedPostAttribute( 'meta' ) || {},
		[]
	);
	const { editPost } = useDispatch( editorStore );
	const setMeta = ( key, value ) => editPost( { meta: { ...meta, [ key ]: value } } );
	return [ meta, setMeta ];
}

/**
 * Public content post types available as targets (excludes our own CPT and
 * attachments).
 *
 * @return {Array} Post type entities.
 */
export function usePostTypes() {
	return useSelect( ( select ) => {
		const types = select( coreStore ).getEntityRecords( 'root', 'postType', { per_page: -1 } ) || [];
		return types.filter( ( type ) => type.viewable && type.slug !== POST_TYPE && type.slug !== 'attachment' );
	}, [] );
}

/**
 * Public taxonomies available as targets.
 *
 * @return {Array} Taxonomy entities.
 */
export function useTaxonomies() {
	return useSelect( ( select ) => {
		const taxes = select( coreStore ).getEntityRecords( 'root', 'taxonomy', { per_page: -1 } ) || [];
		return taxes.filter( ( tax ) => ( tax.visibility ? tax.visibility.public : true ) );
	}, [] );
}
