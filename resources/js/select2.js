// Every dropdown in the logged-in app becomes a Select2 (searchable) dropdown.
import $ from 'jquery';
import select2 from 'select2';

window.$ = window.jQuery = $;
select2(window, $);

$('select.form-select').each(function () {
    const modal = this.closest('.modal');

    $(this).select2({
        theme: 'bootstrap-5',
        width: '100%',
        // Short lists don't need a search box.
        minimumResultsForSearch: 8,
        // Inside a pop-up the list must open within it, or it renders behind.
        dropdownParent: modal ? $(modal) : $(document.body),
    });
});
