import { SnackbarList } from '@wordpress/components';
import { useDispatch, useSelect } from '@wordpress/data';
import { store as noticesStore } from '@wordpress/notices';
import Overview from './screens/Overview';
import Search from './screens/jobs/Search';
import Detail from './screens/jobs/Detail';
import Contacts from './screens/jobs/Contacts';
import Filter from './screens/jobs/Filter';
import Apply from './screens/forms/Apply';
import Company from './screens/forms/Company';
import Account from './screens/forms/Account';
import Privacy from './screens/forms/Privacy';
import Candidates from './screens/Candidates';
import Pages from './screens/website/Pages';
import Appearance from './screens/website/Appearance';
import Feeds from './screens/website/Feeds';
import Connection from './screens/settings/Connection';
import Shortcodes from './screens/settings/Shortcodes';
import Maintenance from './screens/settings/Maintenance';
import Locked from './components/Locked';
import { config } from './api';

/** Scherm per `menu` of `menu/tabblad` (zie Admin::MENU in PHP). */
const SCREENS = {
	overview: Overview,
	'overview/setup': Overview,
	'jobs/search': Search,
	'jobs/detail': Detail,
	'jobs/contacts': Contacts,
	'jobs/filter': Filter,
	'forms/apply': Apply,
	'forms/company': Company,
	'forms/account': Account,
	'forms/privacy': Privacy,
	candidates: Candidates,
	'website/pages': Pages,
	'website/appearance': Appearance,
	'website/feeds': Feeds,
	'settings/connection': Connection,
	'settings/shortcodes': Shortcodes,
	'settings/maintenance': Maintenance,
};

function Snackbars() {
	const notices = useSelect((select) => select(noticesStore).getNotices().filter((n) => n.type === 'snackbar'), []);
	const { removeNotice } = useDispatch(noticesStore);

	return <SnackbarList className="eazymatch-admin__snackbars" notices={notices} onRemove={removeNotice} />;
}

/** Zonder werkende verbinding alleen het overzicht (met de installatie) en Instellingen. */
const isOpen = (screen) => screen === 'overview' || screen === 'overview/setup' || screen.startsWith('settings/');

export default function App({ screen }) {
	const id = SCREENS[screen] ? screen : 'overview';
	const Screen = !config.connected && !isOpen(id) ? Locked : SCREENS[id];

	return (
		<>
			<Screen screen={id} />
			<Snackbars />
		</>
	);
}
