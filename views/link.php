<?php
$browse_url = $admin_path."browse/".$uu->urls();
$l_url = $admin_path."link";
if($uu->urls())
{
	$l_url .= "/".$uu->urls();
}

$demo_full_list = $_GET['demo-full-list'] ?? false;
$custom_dropdown = isset($_GET['custom-dropdown']);

?><div id="body-container">
	<div id="body"><?php
	// TODO: this code is duplicated in 
	// + add.php 
	// + browse.php
	// + edit.php
	// + link.php
	// ancestors
	$a_url = $admin_path."browse";
	for($i = 0; $i < count($uu->ids)-1; $i++)
	{
		$a = $uu->ids[$i];
		$ancestor = $oo->get($a);
		$a_url.= "/".$ancestor["url"];
		?><div class="ancestor">
			<a href="<? echo $a_url; ?>"><? echo $ancestor["name1"]; ?></a>
		</div><?
	}
	// END TODO
	
		// this code is duplicated in:
		// + link.php
		// + add.php
		if($uu->id)
		{
		?><div class="self-container">
			<?php 
				require_once(__DIR__ . '/includes/self.php');
				echo renderSelf($name, $browse_url, $uu->id);
			?>
		</div><?
		}
	if($rr->action != "link") 
	{
		?><div id="form-container">
			<div>
				<p>You are linking to an existing object.</p>
				<p>The linked object will remain in its original location and also appear here.</p> 
				<p>Please choose from the list of active objects:</p>
			</div>
			
			<form 
				enctype="multipart/form-data"
				action="<? echo $l_url; ?>"
				method="post" 
			>	

				<div class="form">
					<div class="select-container"><?
						if($custom_dropdown)
						{
						?><div class="custom-select" data-expanded="false" data-reference="<? echo $uu->id; ?>" data-search-url="<? echo $admin_path; ?>ajax/search-objects.php">
							<div class="custom-select-display" tabindex="0">Type to search&hellip;</div>
							<div class="custom-select-options" role="listbox" hidden></div>
							<input type="hidden" name="wires_toid[]" class="custom-select-value">
						</div><?
						}
						else
						{
						?><select name='wires_toid[]' data-reference="<? echo $uu->id; ?>" data-search-url="<? echo $admin_path; ?>ajax/search-objects.php">
							<option value="" disabled selected>Type to search . . .</option>
						</select><?
						}
						?>
						<div class = 'filter-container'>
							<input class = 'filter_input' type = '' placeholder = 'Filter by keywords'><a href = '#null' class = 'filter_btn'>FILTER...</a><a href = '#null' class = 'clear_btn'>CLEAR...</a>
						</div>
					</div>
					<!-- <button id = 'btn_add_item'>Add new item</button> -->
					<div class="button-container">
						<input 
							name='action' 
							type='hidden' 
							value='link'
						>
						<input 
							name='cancel' 
							type='button' 
							value='Cancel' 
							onClick="<? echo $js_back; ?>"
						>
						<input 
							name='submit' 
							type='submit' 
							value="Link to Object"
						>
						<?php if($demo_full_list): ?>
							<div class="loading-indicator" hidden>Loading records . . .</div>
						<?php endif; ?>
					</div>
				</div>
			</form>
		</div>
		<script>
			const demo_full_list = <?php echo json_encode($demo_full_list); ?>;
			const custom_dropdown = <?php echo json_encode($custom_dropdown); ?>;
			// console.log(demo_full_list);
			/*
			    filter
			*/
			let filter_btn = document.getElementsByClassName('filter_btn')[0];
			let filter_input = document.getElementsByClassName('filter_input')[0];
			let clear_input = document.getElementsByClassName('clear_btn')[0];
			let loading_indicator = document.querySelector('.loading-indicator');
			const PAGE_SIZE = 2000; // rows per page; sent to search-objects.php as &limit=

			if(custom_dropdown) {
				// --- A/B variant: div-based custom listbox instead of <select>/<option> ---
				let root = document.querySelector('.custom-select');
				let display = root.querySelector('.custom-select-display');
				let list = root.querySelector('.custom-select-options');
				let hidden_value = root.querySelector('.custom-select-value');
				let search_url = root.dataset.searchUrl;
				let reference = root.dataset.reference;
				let search_offset = 0;

				function buildRow(item){
					let row = document.createElement('div');
					row.setAttribute('role', 'option');
					row.className = 'custom-option' + (item.role ? ' disabled' : '');
					row.textContent = item.indent + item.name;
					if(!item.role){
						row.addEventListener('click', function(){
							hidden_value.value = item.id;
							display.textContent = item.indent + item.name;
							root.dataset.expanded = 'false';
						});
					}
					return row;
				}

				function appendLoadMoreRow(){
					let row = document.createElement('div');
					row.className = 'custom-option custom-load-more';
					row.textContent = 'Load more…';
					row.addEventListener('click', loadMore);
					list.appendChild(row);
				}

				function removeLoadMoreRow(){
					let existing = list.querySelector('.custom-load-more');
					if(existing)
						list.removeChild(existing);
				}

				function renderRows(items){
					list.innerHTML = '';
					search_offset = 0;
					if(!items.length){
						let row = document.createElement('div');
						row.className = 'custom-option';
						row.textContent = 'No results found';
						list.appendChild(row);
						list.hidden = false;
						return;
					}
					for(let item of items)
						list.appendChild(buildRow(item));
					if(items.length === PAGE_SIZE){
						search_offset = PAGE_SIZE;
						appendLoadMoreRow();
					}
					list.hidden = false;
				}

				function loadMore(){
					let term = filter_input.value.trim();
					let url = search_url + '?term=' + encodeURIComponent(term) + '&reference=' + encodeURIComponent(reference) + '&offset=' + search_offset + '&limit=' + PAGE_SIZE;
					fetch(url)
						.then(res => res.json())
						.then(items => {
							removeLoadMoreRow();
							for(let item of items)
								list.appendChild(buildRow(item));
							if(items.length === PAGE_SIZE){
								search_offset += PAGE_SIZE;
								appendLoadMoreRow();
							}
						})
						.catch(() => alert('Search failed, please try again.'));
				}

				function search(){
					let term = filter_input.value.trim();
					if(!term){
						list.innerHTML = '';
						root.dataset.expanded = 'false';
						return;
					}
					let url = search_url + '?term=' + encodeURIComponent(term) + '&reference=' + encodeURIComponent(reference) + '&limit=' + PAGE_SIZE;
					fetch(url)
						.then(res => res.json())
						.then(renderRows)
						.catch(() => alert('Search failed, please try again.'));
				}

				filter_btn.addEventListener('click', search);
				filter_input.addEventListener('keydown', function(e){
					if(e.key === 'Enter'){
						e.preventDefault();
						search();
					}
				});
				clear_input.addEventListener('click', function(){
					filter_input.value = '';
					list.innerHTML = '';
					list.hidden = true;
					hidden_value.value = '';
					display.textContent = 'Type to search…';
				});
				// clicking outside the listbox closes it, same as a native select's popup
				document.addEventListener('click', function(e){
					if(!root.contains(e.target))
						root.dataset.expanded = 'false';
				});
				display.addEventListener('click', function(e){
					console.log('click');
					root.dataset.expanded = root.dataset.expanded == true ? 'false' : 'true';
				});

				function appendChunkPaced(items, cb){
					requestAnimationFrame(() => requestAnimationFrame(() => {
						for(let item of items)
							list.appendChild(buildRow(item));
						if(cb) cb();
					}));
				}

				function loadFullListDemo(offset, accumulated){
					let url = search_url + '?demo-full-list&reference=' + encodeURIComponent(reference) + '&offset=' + offset + '&limit=' + PAGE_SIZE;
					fetch(url)
						.then(res => res.json())
						.then(items => {
							console.log('loading ' + (offset + 1) + ' - ' + (offset + PAGE_SIZE));
							accumulated = accumulated.concat(items);
							list.hidden = false;

							if(demo_full_list == 2){
								// demo-full-list=2: skip the pacing entirely and
								// append the whole page in one go, to show how
								// that behaves compared to appendChunkPaced
								for(let item of items)
									list.appendChild(buildRow(item));
								if(items.length === PAGE_SIZE)
									loadFullListDemo(offset + PAGE_SIZE, accumulated);
								else if(loading_indicator){
									console.log('full list loaded');
									loading_indicator.hidden = true;
								}
								return;
							}

							// append in small paced chunks so each insertion
							// lands on its own animation frame, instead of
							// blocking the main thread with a whole page at once
							let chunk_size = 10;
							function appendRemaining(remaining){
								if(!remaining.length){
									if(items.length === PAGE_SIZE) {
										loadFullListDemo(offset + PAGE_SIZE, accumulated);
									}
									else if(loading_indicator) {
										console.log('full list loaded');
										loading_indicator.hidden = true;
									}
										
									return;
								}
								appendChunkPaced(remaining.slice(0, chunk_size), () => {
									appendRemaining(remaining.slice(chunk_size));
								});
							}
							appendRemaining(items);
						})
						.catch(() => alert('Search failed, please try again.'));
				}

				if(demo_full_list) {
					if(loading_indicator) loading_indicator.hidden = false;
					// wait until the current (placeholder) display has actually
					// been painted before firing the first full-list request, so the
					// demo shows the quick initial render separately from the
					// ajax population that follows it
					requestAnimationFrame(() => requestAnimationFrame(() => {
						loadFullListDemo(0, []);
					}));
				}

			} else {
			// --- control variant: native <select>/<option>, unchanged ---
			let select = document.querySelector('.select-container > select');
			let placeholder_html = select.innerHTML;
			let search_url = select.dataset.searchUrl;
			let reference = select.dataset.reference;

			let search_offset = 0;
			const LOAD_MORE = '__load_more__';

			function buildOption(item){
				let opt = document.createElement('option');
				opt.value = item.id;
				opt.textContent = item.indent + item.name;
				if(item.role)
					opt.disabled = true;
				return opt;
			}

			function appendLoadMore(){
				let opt = document.createElement('option');
				opt.value = LOAD_MORE;
				opt.textContent = 'Load more…';
				select.appendChild(opt);
			}

			function removeLoadMore(){
				let existing = select.querySelector('option[value="' + LOAD_MORE + '"]');
				if(existing)
					select.removeChild(existing);
			}

			function renderOptions(items, resetting = true){
				if(resetting) {
					select.innerHTML = '';
					search_offset = 0;
				} else {
					let existing_placeholder = select.querySelector('option[value=""]');
					if(existing_placeholder)
						select.removeChild(existing_placeholder);
				}

				if(!items.length){
					let opt = document.createElement('option');
					opt.disabled = true;
					opt.selected = true;
					opt.textContent = 'No results found';
					select.appendChild(opt);
					return;
				}
				for(let item of items)
					select.appendChild(buildOption(item));
				select.options[0].selected = true;
				if(items.length === PAGE_SIZE){
					search_offset = PAGE_SIZE;
					appendLoadMore();
				}
			}

			function loadMore(){
				let term = filter_input.value.trim();
				let url = search_url + '?term=' + encodeURIComponent(term) + '&reference=' + encodeURIComponent(reference) + '&offset=' + search_offset + '&limit=' + PAGE_SIZE;
				fetch(url)
					.then(res => res.json())
					.then(items => {
						removeLoadMore();
						for(let item of items)
							select.appendChild(buildOption(item));
						if(items.length === PAGE_SIZE){
							search_offset += PAGE_SIZE;
							appendLoadMore();
						}
					})
					.catch(() => alert('Search failed, please try again.'));
			}

			select.addEventListener('change', function(){
				if(select.value === LOAD_MORE)
					loadMore();
			});

			function search(){
				let term = filter_input.value.trim();
				if(!term){
					select.innerHTML = placeholder_html;
					return;
				}
				let url = search_url + '?term=' + encodeURIComponent(term) + '&reference=' + encodeURIComponent(reference) + '&limit=' + PAGE_SIZE;
				fetch(url)
					.then(res => res.json())
					.then(renderOptions)
					.catch(() => alert('Search failed, please try again.'));
			}

			filter_btn.addEventListener('click', search);
			filter_input.addEventListener('keydown', function(e){
				if(e.key === 'Enter'){
					e.preventDefault();
					search();
				}
			});
			clear_input.addEventListener('click', function(){
				filter_input.value = '';
				select.innerHTML = placeholder_html;
			});
			function appendChunkPaced(items, cb){
				requestAnimationFrame(() => requestAnimationFrame(() => {
					for(let item of items)
						select.appendChild(buildOption(item));
					if(cb) cb();
				}));
			}

			function loadFullListDemo(offset, accumulated){
				let url = search_url + '?demo-full-list&reference=' + encodeURIComponent(reference) + '&offset=' + offset + '&limit=' + PAGE_SIZE;
				
				fetch(url)
					.then(res => res.json())
					.then(items => {
						accumulated = accumulated.concat(items);
						let existing_placeholder = select.querySelector('option[value=""]');
						if(existing_placeholder)
							select.removeChild(existing_placeholder);

						if(demo_full_list == 2){
							// demo-full-list=2: skip the pacing entirely and
							// append the whole page in one go, to show how
							// that behaves compared to appendChunkPaced
							for(let item of items)
								select.appendChild(buildOption(item));
							if(items.length === PAGE_SIZE)
								loadFullListDemo(offset + PAGE_SIZE, accumulated);
							else if(loading_indicator){
								console.log('full list loaded');
								loading_indicator.hidden = true;
							}
							return;
						}

						// append in small paced chunks so each insertion
						// lands on its own animation frame, instead of
						// blocking the main thread with a whole page at once
						let chunk_size = 10;
						function appendRemaining(remaining){
							if(!remaining.length){
								if(items.length === PAGE_SIZE)
									loadFullListDemo(offset + PAGE_SIZE, accumulated);
								else if(loading_indicator) {
									console.log('full list loaded');
									loading_indicator.hidden = true;
								}
								return;
							}
							appendChunkPaced(remaining.slice(0, chunk_size), () => {
								appendRemaining(remaining.slice(chunk_size));
							});
						}
						console.log('loaded: ' + (offset + 1) + ' - ' + (offset + items.length));
						appendRemaining(items);
					})
					.catch(() => alert('Search failed, please try again.'));
			}

			if(demo_full_list) {
				if(loading_indicator) loading_indicator.hidden = false;
				// wait until the current (placeholder) option has actually
				// been painted before firing the first full-list request, so the
				// demo shows the quick initial render separately from the
				// ajax population that follows it
				requestAnimationFrame(() => requestAnimationFrame(() => {
					loadFullListDemo(0, []);
				}));
			}

			} // end native <select> variant
		</script>
	<? 
	} 
	else 
	{
		// create / reactivate wire 
		// TODO:
		// + look for an inactive wire with the same fromid and toid?
		//   to avoid re-creating wires that are just inactive?
		//   is this worth the computation?
		if($rr->wires_toid)
		{
			$wires_toids = $rr->wires_toid;
			foreach($wires_toids as $wid){
				$wires_toid = addslashes($wid);
				$ww->create_wire($uu->id, $wires_toid);
			}
			
		?><div>Record linked successfully.</div><?
		}
		else
		{
		?><div>Record not linked, please <a href="<? echo $js_back; ?>">try again</a>.</div><?
		}
	}
	?></div>
</div>
