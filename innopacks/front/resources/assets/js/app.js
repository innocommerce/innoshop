import './inno-bootstrap';
import { initInno, bindGlobalEvents } from './inno-init';
import './inno-validation';
import './inno-header';
import './inno-footer';
import './inno-autocomplete';

initInno();

$(function () {
  bindGlobalEvents();
  if (window.bootstrap && window.bootstrap.Tooltip) {
    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(function (el) {
      window.bootstrap.Tooltip.getOrCreateInstance(el);
    });
  }
});
