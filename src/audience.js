/**
 * The audience (WHO) control: auth state, plus an optional role restriction
 * nested under "Logged-in users only". Roles come from window.hwPopupSidebar.
 */

import { RadioControl, CheckboxControl, BaseControl } from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import { META, AUTH } from './constants';

export default function AudienceControl( { meta, setMeta } ) {
	const stored = meta[ META.AUDIENCE ];
	const audience = stored && typeof stored === 'object' ? stored : { auth: AUTH.ANY, roles: [] };
	const auth = audience.auth || AUTH.ANY;
	const roles = Array.isArray( audience.roles ) ? audience.roles : [];
	const allRoles = ( window.hwPopupSidebar && window.hwPopupSidebar.roles ) || [];

	const setAuth = ( value ) => setMeta( META.AUDIENCE, { auth: value, roles: value === AUTH.IN ? roles : [] } );
	const toggleRole = ( slug, checked ) => {
		const next = checked ? [ ...roles, slug ] : roles.filter( ( role ) => role !== slug );
		setMeta( META.AUDIENCE, { auth: AUTH.IN, roles: next } );
	};

	return (
		<BaseControl __nextHasNoMarginBottom label={ __( 'Audience', 'simple-popup-block-editor' ) }>
			<RadioControl
				selected={ auth }
				options={ [
					{ value: AUTH.ANY, label: __( 'Everyone', 'simple-popup-block-editor' ) },
					{ value: AUTH.OUT, label: __( 'Logged-out visitors only', 'simple-popup-block-editor' ) },
					{ value: AUTH.IN, label: __( 'Logged-in users only', 'simple-popup-block-editor' ) },
				] }
				onChange={ setAuth }
			/>
			{ auth === AUTH.IN && allRoles.length > 0 && (
				<div style={ { marginTop: 8 } }>
					<p>{ __( 'Restrict to roles (optional):', 'simple-popup-block-editor' ) }</p>
					{ allRoles.map( ( role ) => (
						<CheckboxControl
							key={ role.value }
							label={ role.label }
							checked={ roles.includes( role.value ) }
							onChange={ ( checked ) => toggleRole( role.value, checked ) }
							__nextHasNoMarginBottom
						/>
					) ) }
				</div>
			) }
		</BaseControl>
	);
}
