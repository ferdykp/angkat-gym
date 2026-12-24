import Alpine from 'alpinejs';
import focus from '@alpinejs/focus';
import sort from '@alpinejs/sort';
import chart from './components/chart';
import exerciseBrowser from './components/exerciseBrowser';
import onboarding from './components/onboarding';
import routineBuilder from './components/routineBuilder';
import syncStatus from './components/syncStatus';
import workoutSession from './components/workoutSession';
import { pendingDelete, startAutoSync } from './lib/sync';
import { startWorkout } from './lib/workout';
import { openSessions } from './lib/db';
import { installPrompt } from './lib/pwa';
import { api } from './lib/api';
import { shareCard } from './lib/shareCard';
import { pushSubscription, pushUnsubscribe } from './lib/push';
import './lib/nav';

window.startWorkout = startWorkout;
window.openSessions = openSessions;
window.pendingDelete = pendingDelete;
window.shareCard = shareCard;
window.pushSubscription = pushSubscription;
window.pushUnsubscribe = pushUnsubscribe;

Alpine.plugin(focus);
Alpine.plugin(sort);
Alpine.data('chart', chart);
Alpine.data('exerciseBrowser', exerciseBrowser);
Alpine.data('installPrompt', installPrompt);
Alpine.data('onboarding', onboarding);
Alpine.data('routineBuilder', routineBuilder);
Alpine.data('syncStatus', syncStatus);
Alpine.data('workoutSession', workoutSession);

window.Alpine = Alpine;
Alpine.start();

if (window.Angkat?.user) startAutoSync();

// "Today", weeks and the calendar follow the device zone; offline failures retry on the next page load.
const tz = Intl.DateTimeFormat().resolvedOptions().timeZone;
if (typeof window.Angkat?.timezone === 'string' && tz && window.Angkat.timezone !== tz && navigator.onLine) {
    api('/me/settings', { method: 'PUT', body: { timezone: tz } }).catch(() => {});
}
