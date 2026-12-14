<?php
$browse_url = $admin_path."browse/".$uu->urls();
$l_url = $admin_path."link";
if($uu->urls())
{
	$l_url .= "/".$uu->urls();
}


?><div id="body-container">
	<div id="body"><?php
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
					<div class="select-container">
						<select name='wires_toid[]' data-reference="<? echo $uu->id; ?>" data-search-url="<? echo $admin_path; ?>ajax/search-objects.php">
							<option value="" disabled selected>Type to search . . .</option>
						</select>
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
					</div>
				</div>
			</form>
		</div>
		<script>
			/*
			    filter
			*/
			let filter_btn = document.getElementsByClassName('filter_btn')[0];
			let filter_input = document.getElementsByClassName('filter_input')[0];
			let clear_input = document.getElementsByClassName('clear_btn')[0];
			let loading_indicator = document.querySelector('.loading-indicator');
			const PAGE_SIZE = 2000; // rows per page; sent to search-objects.php as &limit=

			// shared by both A/B variants: fetches + paginates the full list for the
			// demo-full-list demo. appendItem/beforeAppendPage are supplied per-variant
			// so the native <select> and the custom listbox can each target their own DOM.
			function makeLoadFullListDemo(search_url, reference, appendItem, beforeAppendPage){
				function appendChunkPaced(items, cb){
					requestAnimationFrame(() => requestAnimationFrame(() => {
						for(let item of items)
							appendItem(item);
						if(cb) cb();
					}));
				}

				function loadFullListDemo(offset, accumulated){
					// demo-full-list=1: paginate by PAGE_SIZE, render each page
					//                    paced in chunks.
					// demo-full-list=2: fetch every matching row in one unbounded
					//                    request (limit=0, no pagination), still
					//                    render paced in chunks.
					// demo-full-list=3: same unbounded fetch as 2, but render
					//                    the whole result in one shot, no pacing.
					let limit = PAGE_SIZE;
					let url = search_url + '?demo-full-list&reference=' + encodeURIComponent(reference) + '&offset=' + offset + '&limit=' + limit;
					fetch(url)
						.then(res => res.json())
						.then(items => {
							accumulated = accumulated.concat(items);
							beforeAppendPage();

							// append in small paced chunks so each insertion
							// lands on its own animation frame, instead of
							// blocking the main thread with a whole page at once
							let chunk_size = 50;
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
							console.log('loaded: ' + (offset + 1) + ' - ' + (offset + items.length));
							appendRemaining(items);
						})
						.catch(() => alert('Search failed, please try again.'));
				}

				return loadFullListDemo;
			}

			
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
			let loadFullListDemo = makeLoadFullListDemo(
				search_url,
				reference,
				function(item){ select.appendChild(buildOption(item)); },
				function(){
					let existing_placeholder = select.querySelector('option[value=""]');
					if(existing_placeholder)
						select.removeChild(existing_placeholder);
				}
			);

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
