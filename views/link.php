<?php
$browse_url = $admin_path."browse/".$uu->urls();
$l_url = $admin_path."link";
if($uu->urls())
{
	$l_url .= "/".$uu->urls();
}
if($display_id)
	$l_url .= '?display-id=1';

?><div id="body-container">
	<div id="body"><?php
	require_once(__DIR__ . '/includes/ancestors.php');
	echo renderAncestors($uu->ids);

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
		<script src="<?php echo $admin_path; ?>static/js/object-search-select.js"></script>
		<script>
			let loading_indicator = document.querySelector('.loading-indicator');
			const display_id = <?php echo json_encode($display_id); ?>;
			function buildOption(item){
				let opt = document.createElement('option');
				opt.value = item.id;
				let content = item.indent + item.name;
				if( display_id ) content = `[${item.id}] ${content}`; 
				opt.textContent = content;
				if(item.role)
					opt.disabled = true;
				return opt;
			}

			let search_ctx = initObjectSearchSelect({
				pageSize: 2000,
				buildOption: buildOption
			});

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
					let limit = search_ctx.pageSize;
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
									if(items.length === search_ctx.pageSize) {
										loadFullListDemo(offset + search_ctx.pageSize, accumulated);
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

			let loadFullListDemo = makeLoadFullListDemo(
				search_ctx.searchUrl,
				search_ctx.reference,
				function(item){ search_ctx.select.appendChild(buildOption(item)); },
				function(){
					let existing_placeholder = search_ctx.select.querySelector('option[value=""]');
					if(existing_placeholder)
						search_ctx.select.removeChild(existing_placeholder);
				}
			);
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
