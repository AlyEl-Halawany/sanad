import './bootstrap';
import Alpine from 'alpinejs';
import { registerInbox } from './live';

window.Alpine = Alpine;
registerInbox(Alpine);
Alpine.start();
