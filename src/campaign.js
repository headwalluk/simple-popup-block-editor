/**
 * Campaign ID display + "Start new campaign" button.
 *
 * Incrementing the campaign ID invalidates every visitor's localStorage
 * dismissal key, so everyone sees the popup again. The change is applied to the
 * edited post; the user saves to persist it.
 */

import { Button, BaseControl } from '@wordpress/components';
import { __, sprintf } from '@wordpress/i18n';
import { META } from './constants';

export default function CampaignControl( { meta, setMeta } ) {
	const campaign = parseInt( meta[ META.CAMPAIGN_ID ] ?? 1, 10 ) || 1;

	const startNew = () => {
		// eslint-disable-next-line no-alert
		const confirmed = window.confirm(
			__( 'Start a new campaign? Everyone will see this popup again.', 'simple-popup-block-editor' )
		);
		if ( confirmed ) {
			setMeta( META.CAMPAIGN_ID, campaign + 1 );
		}
	};

	return (
		<BaseControl __nextHasNoMarginBottom label={ __( 'Campaign', 'simple-popup-block-editor' ) }>
			<p>
				{ sprintf(
					/* translators: %d: current campaign ID. */
					__( 'Current campaign ID: %d', 'simple-popup-block-editor' ),
					campaign
				) }
			</p>
			<Button variant="secondary" onClick={ startNew }>
				{ __( 'Start new campaign', 'simple-popup-block-editor' ) }
			</Button>
			<p style={ { marginTop: 8, fontStyle: 'italic' } }>
				{ __(
					'Increments the campaign ID so every visitor sees this popup again. Save to apply.',
					'simple-popup-block-editor'
				) }
			</p>
		</BaseControl>
	);
}
