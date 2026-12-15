import { store as coreStore, useEntityRecord } from '@wordpress/core-data';
import { useDispatch } from '@wordpress/data';

/** De WordPress-instellingen (register_setting met show_in_rest) als bewerkbaar record. */
export function useSiteSettings() {
	const { editedRecord, hasEdits, edit, isResolving } = useEntityRecord('root', 'site');
	const { saveEditedEntityRecord } = useDispatch(coreStore);

	return {
		values: editedRecord || {},
		loading: isResolving && !editedRecord?.title,
		hasEdits,
		set: (name, value) => edit({ [name]: value }),
		save: () => saveEditedEntityRecord('root', 'site', undefined, { throwOnError: true }),
	};
}
