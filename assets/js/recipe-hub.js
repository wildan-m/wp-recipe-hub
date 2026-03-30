/**
 * Recipe Hub — Frontend JavaScript
 *
 * Handles AJAX form submissions, star ratings, and search/filter.
 *
 * @package RecipeHub
 */

(function ($) {
    'use strict';

    /* ---------------------------------------------------------------
       Helper: show a message inside a container
       --------------------------------------------------------------- */
    function showMessage(container, type, text) {
        var cls = type === 'success' ? 'rh-message-success' : 'rh-message-error';
        $(container).html('<div class="' + cls + '">' + text + '</div>');
    }

    /* ---------------------------------------------------------------
       Profile form (AJAX)
       --------------------------------------------------------------- */
    $(document).on('submit', '#rh-profile-form', function (e) {
        e.preventDefault();

        var $form = $(this);
        var $btn  = $form.find('button[type="submit"]');

        $btn.prop('disabled', true).text('Saving...');

        $.ajax({
            url:  recipeHub.ajaxUrl,
            type: 'POST',
            data: $form.serialize() + '&action=rh_update_profile',
            success: function (res) {
                if (res.success) {
                    showMessage('#rh-profile-message', 'success', res.data.message);
                } else {
                    showMessage('#rh-profile-message', 'error', res.data.message);
                }
            },
            error: function () {
                showMessage('#rh-profile-message', 'error', 'An unexpected error occurred.');
            },
            complete: function () {
                $btn.prop('disabled', false).text('Save Profile');
            }
        });
    });

    /* ---------------------------------------------------------------
       Recipe submission form (AJAX with file upload)
       --------------------------------------------------------------- */
    $(document).on('submit', '#rh-submission-form', function (e) {
        e.preventDefault();

        var $form = $(this);
        var $btn  = $form.find('button[type="submit"]');
        var data  = new FormData(this);

        data.append('action', 'rh_submit_recipe');

        $btn.prop('disabled', true).text('Submitting...');

        $.ajax({
            url:         recipeHub.ajaxUrl,
            type:        'POST',
            data:        data,
            processData: false,
            contentType: false,
            success: function (res) {
                if (res.success) {
                    showMessage('#rh-submission-message', 'success', res.data.message);
                    if (!$form.find('input[name="recipe_id"]').val()) {
                        $form[0].reset();
                    }
                } else {
                    showMessage('#rh-submission-message', 'error', res.data.message);
                }
            },
            error: function () {
                showMessage('#rh-submission-message', 'error', 'An unexpected error occurred.');
            },
            complete: function () {
                $btn.prop('disabled', false).text('Submit Recipe');
            }
        });
    });

    /* ---------------------------------------------------------------
       Star Rating
       --------------------------------------------------------------- */
    $(document).on('click', '.rh-star', function () {
        var $star   = $(this);
        var $widget = $star.closest('.rh-rating-widget');
        var postId  = $widget.data('post-id');
        var rating  = $star.data('value');

        $.ajax({
            url:  recipeHub.ajaxUrl,
            type: 'POST',
            data: {
                action:  'rh_rate_recipe',
                nonce:   recipeHub.nonce,
                post_id: postId,
                rating:  rating
            },
            success: function (res) {
                if (res.success) {
                    // Update stars visually.
                    $widget.find('.rh-star').each(function () {
                        var v = $(this).data('value');
                        $(this).toggleClass('filled', v <= Math.round(res.data.average));
                    });
                    // Update info text.
                    $widget.find('.rh-rating-info').html(
                        '<strong>' + parseFloat(res.data.average).toFixed(1) + '</strong> / 5 (' + res.data.count + ' ratings)'
                    );
                }
            }
        });
    });

    // Hover preview for stars.
    $(document).on('mouseenter', '.rh-star', function () {
        var val = $(this).data('value');
        $(this).closest('.rh-stars').find('.rh-star').each(function () {
            $(this).toggleClass('filled', $(this).data('value') <= val);
        });
    });

    $(document).on('mouseleave', '.rh-stars', function () {
        var userRating = parseInt($(this).data('user-rating'), 10) || 0;
        $(this).find('.rh-star').each(function () {
            // Restore to the average-based fill on mouse leave.
            // The server re-renders on page load; for now restore user rating.
            $(this).toggleClass('filled', $(this).data('value') <= userRating);
        });
    });

    /* ---------------------------------------------------------------
       AJAX Search / Filter
       --------------------------------------------------------------- */
    var searchPage = 1;

    function loadRecipes(page, append) {
        var data = {
            action:     'rh_search_recipes',
            nonce:      recipeHub.nonce,
            keyword:    $('#rh-search-keyword').val(),
            cuisine:    $('#rh-search-cuisine').val(),
            difficulty: $('#rh-search-difficulty').val(),
            sort:       $('#rh-search-sort').val(),
            page:       page
        };

        $.ajax({
            url:  recipeHub.ajaxUrl,
            type: 'POST',
            data: data,
            success: function (res) {
                if (res.success) {
                    if (append) {
                        $('#rh-search-results').append(res.data.html);
                    } else {
                        $('#rh-search-results').html(res.data.html);
                    }
                    if (res.data.has_more) {
                        $('#rh-load-more-wrap').show();
                    } else {
                        $('#rh-load-more-wrap').hide();
                    }
                }
            }
        });
    }

    $(document).on('submit', '#rh-search-form', function (e) {
        e.preventDefault();
        searchPage = 1;
        loadRecipes(1, false);
    });

    $(document).on('change', '#rh-search-cuisine, #rh-search-difficulty, #rh-search-sort', function () {
        searchPage = 1;
        loadRecipes(1, false);
    });

    $(document).on('click', '#rh-load-more', function () {
        searchPage++;
        loadRecipes(searchPage, true);
    });

})(jQuery);
