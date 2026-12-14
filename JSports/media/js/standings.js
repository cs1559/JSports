// Used to auto load the standings page via AJAX passing no programid.

jQuery( document ).ready(function() {

		jQuery.ajax({
			    url: 'index.php?option=com_jsports&view=standings&layout=show&tmpl=component',
			    type: 'POST',
				dataType: 'html',
				beforeSend: function() {
					spinner.removeAttribute('hidden');
				},	
	    		success: function(data){
	    			jQuery("#standings-container").html(data);
	    			jQuery("#standings-container").focus();
	    		},
	    		complete: function() {
	  				jQuery("#standings-activity-image").html("");   
	  				spinner.setAttribute('hidden','');
	    		}	    		
			});		

});

// Function to retrieve standings based on change in the program list.
jQuery("#program-list").change(function(){

		jQuery.ajax({
			    url: 'index.php?option=com_jsports&view=standings&layout=show&tmpl=component',
			    data: '&programid=' + jQuery("#program-list option:selected").val(),
			    type: 'POST',
				dataType: 'html',
				beforeSend: function() {
					spinner.removeAttribute('hidden');
				},	
	    		success: function(data){
	    			jQuery("#standings-container").html(data);
	    			jQuery("#standings-container").focus();
	    		},
	    		complete: function() {
	  				jQuery("#standings-activity-image").html("");   
	  				spinner.setAttribute('hidden','');
	    		}	    		
			});		
	
});

// "Jump to division" dropdown.
// The standings markup is loaded into #standings-container by AJAX (and
// replaced whenever the program changes), so listen at the document level
// instead of binding to the select directly.
document.addEventListener('change', function (event) {
	var select = event.target;
	if (!select || select.id !== 'standings-division-select' || !select.value) {
		return;
	}

	var target = document.getElementById(select.value);
	if (!target) {
		return;
	}

	var reduceMotion = window.matchMedia
		&& window.matchMedia('(prefers-reduced-motion: reduce)').matches;

	target.scrollIntoView({ behavior: reduceMotion ? 'auto' : 'smooth', block: 'start' });

	// Flash the division so it's obvious where the page landed.
	// Removing and re-adding the class restarts the animation if the
	// same division is picked twice in a row.
	target.classList.remove('standings-division-highlight');
	void target.offsetWidth;
	target.classList.add('standings-division-highlight');
	target.addEventListener('animationend', function clear(e) {
		if (e.target.classList.contains('standings-division-title')) {
			target.classList.remove('standings-division-highlight');
			target.removeEventListener('animationend', clear);
		}
	});

	// Move keyboard / screen reader focus to the division heading.
	var heading = target.querySelector('.standings-division-title');
	if (heading) {
		heading.setAttribute('tabindex', '-1');
		heading.focus({ preventScroll: true });
	}

	// Reset so the same division can be picked again after using "Top".
	select.value = '';
});
