import { Modal } from '@tabler/core';
import './select2';

// Reopen a modal that came back with validation errors.
document.querySelectorAll('.modal[data-show]').forEach((el) => new Modal(el).show());

import './court-timers';
