import './bootstrap';

import Alpine from 'alpinejs';
import dojoDirectory from './dojo-directory';
import senseiAutocomplete from './sensei-autocomplete';
import profileRegion from './profile-region';
import verificationChecklist from './verification-checklist';
import { downloadMemberCard } from './member-card-export';

window.downloadKkiMemberCard = downloadMemberCard;

window.Alpine = Alpine;

Alpine.data('profileRegion', profileRegion);
Alpine.data('dojoDirectory', dojoDirectory);
Alpine.data('senseiAutocomplete', senseiAutocomplete);
Alpine.data('verificationChecklist', verificationChecklist);
Alpine.start();

import './table-controls';

import './create-form-modal';

import './auth-modal';

import './page-loader';

import './public-statistics';
import './member-map';
import '../css/member-map.css';
