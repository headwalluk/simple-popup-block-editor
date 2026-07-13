/**
 * Campaign control — a single-select over the hw_popup_campaign taxonomy.
 *
 * A popup belongs to exactly one campaign term. That term's term_id is the last
 * segment of the localStorage dismissal key, so pointing a popup at a different
 * campaign resets dismissals with no dedicated server action — pick an existing
 * campaign or create a new one to "start fresh".
 *
 * Terms are read/written through the post's taxonomy attribute (an array of term
 * ids keyed by the taxonomy's REST base); we keep it to a single id here, and the
 * server (Campaign::normalize_terms) enforces the same on every save/REST write.
 */

import { BaseControl, SelectControl, TextControl, Button, Flex, FlexBlock, FlexItem } from '@wordpress/components';
import { useSelect, useDispatch } from '@wordpress/data';
import { store as editorStore } from '@wordpress/editor';
import { store as coreStore } from '@wordpress/core-data';
import { useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { TAXONOMY } from './constants';

export default function CampaignControl() {
	const [ newName, setNewName ] = useState( '' );
	const [ creating, setCreating ] = useState( false );

	// All campaign terms, and the term(s) currently assigned to this popup.
	const { terms, hasResolved, selected } = useSelect( ( select ) => {
		const query = { per_page: -1, orderby: 'name', order: 'asc', context: 'view' };
		const assigned = select( editorStore ).getEditedPostAttribute( TAXONOMY );

		return {
			terms: select( coreStore ).getEntityRecords( 'taxonomy', TAXONOMY, query ) || [],
			hasResolved: select( coreStore ).hasFinishedResolution( 'getEntityRecords', [ 'taxonomy', TAXONOMY, query ] ),
			// Single-term model: the first assigned id, or 0 when none is set yet.
			selected: Array.isArray( assigned ) && assigned.length ? parseInt( assigned[ 0 ], 10 ) : 0,
		};
	}, [] );

	const { editPost } = useDispatch( editorStore );
	const { saveEntityRecord } = useDispatch( coreStore );

	// Assign exactly one term (or none). Kept an array to match the REST shape;
	// the server trims to a single term regardless.
	const assign = ( termId ) => {
		const id = parseInt( termId, 10 ) || 0;
		editPost( { [ TAXONOMY ]: id ? [ id ] : [] } );
	};

	const createCampaign = async () => {
		const name = newName.trim();

		if ( '' === name ) {
			// Nothing typed — no-op; the Create button is disabled in this state
			// too, this guards the programmatic path.
			return;
		}

		setCreating( true );
		try {
			const term = await saveEntityRecord( 'taxonomy', TAXONOMY, { name } );
			if ( term && term.id ) {
				assign( term.id );
				setNewName( '' );
			}
		} finally {
			setCreating( false );
		}
	};

	const options = [
		// Empty selection: the server assigns the "Default" campaign on save.
		{ value: '', label: __( '— Default (assigned on save) —', 'simple-popup-block-editor' ) },
		...terms.map( ( term ) => ( { value: String( term.id ), label: term.name } ) ),
	];

	return (
		<BaseControl __nextHasNoMarginBottom label={ __( 'Campaign', 'simple-popup-block-editor' ) }>
			<SelectControl
				value={ selected ? String( selected ) : '' }
				options={ options }
				disabled={ ! hasResolved }
				onChange={ assign }
				__nextHasNoMarginBottom
			/>

			<Flex align="flex-end" gap={ 2 } style={ { marginTop: 8 } }>
				<FlexBlock>
					<TextControl
						label={ __( 'New campaign name', 'simple-popup-block-editor' ) }
						value={ newName }
						onChange={ setNewName }
						onKeyDown={ ( event ) => {
							if ( 'Enter' === event.key ) {
								event.preventDefault();
								createCampaign();
							}
						} }
						__nextHasNoMarginBottom
					/>
				</FlexBlock>
				<FlexItem>
					<Button
						variant="secondary"
						onClick={ createCampaign }
						isBusy={ creating }
						disabled={ creating || '' === newName.trim() }
					>
						{ __( 'Create', 'simple-popup-block-editor' ) }
					</Button>
				</FlexItem>
			</Flex>

			<p style={ { marginTop: 8, fontStyle: 'italic' } }>
				{ __(
					'A popup belongs to one campaign. Pointing it at a different campaign makes every visitor see it again. Save to apply.',
					'simple-popup-block-editor'
				) }
			</p>
		</BaseControl>
	);
}
