import Alpine from 'alpinejs';
import sort from '@alpinejs/sort';
import chart from './components/chart';
import exerciseBrowser from './components/exerciseBrowser';
import onboarding from './components/onboarding';
import routineBuilder from './components/routineBuilder';
import ruler from './components/ruler';
import syncStatus from './components/syncStatus';
import workoutSession from './components/workoutSession';
import { pendingDelete, startAutoSync } from './lib/sync';
import { startWorkout } from './lib/workout';
import { openSessions } from './lib/db';
import { installPrompt } from './lib/pwa';
import './lib/nav';

window.startWorkout = startWorkout;
window.openSessions = openSessions;
window.pendingDelete = pendingDelete;

Alpine.plugin(sort);
Alpine.data('chart', chart);
Alpine.data('exerciseBrowser', exerciseBrowser);
Alpine.data('installPrompt', installPrompt);
Alpine.data('onboarding', onboarding);
Alpine.data('routineBuilder', routineBuilder);
Alpine.data('ruler', ruler);
Alpine.data('syncStatus', syncStatus);
Alpine.data('workoutSession', workoutSession);

window.Alpine = Alpine;
Alpine.start();

if (window.Angkat?.user) startAutoSync();
