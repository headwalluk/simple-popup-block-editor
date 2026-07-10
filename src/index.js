/**
 * Editor entry point: register the popup settings sidebar, but only when
 * editing a hw_popup post.
 */

import { registerPlugin } from '@wordpress/plugins';
import { useSelect } from '@wordpress/data';
import { store as editorStore } from '@wordpress/editor';
import PopupPanels from './panel';
import { POST_TYPE } from './constants';

const Sidebar = () => {
	const postType = useSelect( ( select ) => select( editorStore ).getCurrentPostType(), [] );

	if ( postType !== POST_TYPE ) {
		return null;
	}

	return <PopupPanels />;
};

registerPlugin( 'hw-popup-sidebar', { render: Sidebar } );
