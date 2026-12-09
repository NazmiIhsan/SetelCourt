import { Modal } from 'bootstrap';
import 'admin-lte';

// Reopen a modal that came back with validation errors.
document.querySelectorAll('.modal[data-show]').forEach((el) => new Modal(el).show());
