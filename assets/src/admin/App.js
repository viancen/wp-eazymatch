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
import Setup from './screens/Setup';
import Pages from './screens/Pages';
import Locked from './components/Locked';
import { config } from './api';

const SCREENS = {
	global: Global,
	setup: Setup,
	pages: Pages,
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

/** Zonder werkende verbinding alleen Verbinding, de installatie en het shortcode-overzicht. */
const OPEN = ['global', 'setup', 'shortcodes'];

export default function App({ screen }) {
	const Screen = !config.connected && !OPEN.includes(screen) ? Locked : SCREENS[screen] || Global;

	return (
		<>
			<Screen screen={screen} />
			<Snackbars />
		</>
	);
}
