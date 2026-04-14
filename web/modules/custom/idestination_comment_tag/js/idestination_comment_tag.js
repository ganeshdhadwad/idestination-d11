/**
 * @file
 * JavaScript for iDestination Comment Tag typeahead functionality.
 */
(function ($, Drupal) {
  'use strict';

  Drupal.behaviors.idestinationCommentTag = {
    attach: function (context, settings) {
      // Typeahead functionality for @ mentions in comment body.
      $(context).find('.form-textarea').once('comment-tag').on('keyup', function (e) {
        var text = $(this).val();
        var lastWord = text.split(/\s/).pop();

        if (lastWord.charAt(0) === '@' && lastWord.length > 1) {
          $.get(Drupal.url('typehead/json'), {
            searchword: lastWord,
            count: 5
          }, function (data) {
            $('#typeahead-dropdown').html(data).show();
          });
        } else {
          $('#typeahead-dropdown').hide();
        }
      });

      // Handle selection from typeahead dropdown.
      $(document).on('click', '#typeahead-dropdown .js-nav', function (e) {
        e.preventDefault();
        var fn = $(this).data('fn');
        var ln = $(this).data('ln');
        var searchQuery = $(this).data('search-query');
        var textarea = $('.form-textarea');
        var currentVal = textarea.val();
        var tag = '#' + fn + '_' + ln;
        textarea.val(currentVal.replace('@' + searchQuery, tag));
        $('#typeahead-dropdown').hide();
      });
    }
  };

})(jQuery, Drupal);
