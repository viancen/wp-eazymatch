import { SnackbarList } from '@wordpress/components';
import { useDispatch, useSelect } from '@wordpress/data';
import { store as noticesStore } from '@wordpress/notices';
import Global from './screens/Global';
import Job from './screens/Job';
import Managers from './screens/Managers';
import Cv from './screens/Cv';
import Forms from './screens/Forms';
import Avg from './screens/Avg';
import AccountForms from './screens/AccountForms';
import Styling from './screens/Styling';
import Sharing from './screens/Sharing';
import Shortcodes from './screens/Shortcodes';
import Theme from './screens/Theme';

const SCREENS = {
	global: Global,
	job: Job,
	managers: Managers,
	cv: Cv,
	forms: Forms,
	avg: Avg,
	'account-forms': AccountForms,
	styling: Styling,
	sharing: Sharing,
	shortcodes: Shortcodes,
	theme: Theme,
};

function Snackbars() {
	const notices = useSelect((select) => select(noticesStore).getNotices().filter((n) => n.type === 'snackbar'), []);
	const { removeNotice } = useDispatch(noticesStore);

	return <SnackbarList className="eazymatch-admin__snackbars" notices={notices} onRemove={removeNotice} />;
}

export default function App({ screen }) {
	const Screen = SCREENS[screen] || Global;

	return (
		<>
			<Screen />
			<Snackbars />
		</>
	);
}
