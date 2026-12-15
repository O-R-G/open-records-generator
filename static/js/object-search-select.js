/*
	Shared by views/copy.php and views/link.php: wires up the native
	<select> + filter/search/"load more" behavior against
	ajax/search-objects.php. Each page passes its own buildOption()
	to render <option> markup the way it needs (family-role tracking,
	display id, disabling, etc).
*/
function initObjectSearchSelect(options){
	options = options || {};
	let pageSize = options.pageSize || 50;
	let buildOption = options.buildOption || function(item){
		let opt = document.createElement('option');
		opt.value = item.id;
		opt.textContent = item.indent + item.name;
		return opt;
	};

	let filter_btn = document.getElementsByClassName('filter_btn')[0];
	let filter_input = document.getElementsByClassName('filter_input')[0];
	let clear_input = document.getElementsByClassName('clear_btn')[0];
	let select = document.querySelector('.select-container > select');
	let placeholder_html = select.innerHTML;
	let search_url = select.dataset.searchUrl;
	let reference = select.dataset.reference;

	let search_offset = 0;
	const LOAD_MORE = '__load_more__';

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

	function renderOptions(items){
		select.innerHTML = '';
		search_offset = 0;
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
		if(items.length === pageSize){
			search_offset = pageSize;
			appendLoadMore();
		}
	}

	function loadMore(){
		let term = filter_input.value.trim();
		let url = search_url + '?term=' + encodeURIComponent(term) + '&reference=' + encodeURIComponent(reference) + '&offset=' + search_offset + '&limit=' + pageSize;
		fetch(url)
			.then(res => res.json())
			.then(items => {
				removeLoadMore();
				for(let item of items)
					select.appendChild(buildOption(item));
				if(items.length === pageSize){
					search_offset += pageSize;
					appendLoadMore();
				}
			})
			.catch(() => alert('Search failed, please try again.'));
	}

	select.addEventListener('change', function(){
		if(select.value === LOAD_MORE)
			loadMore();
	});

	function showSearching(){
		select.innerHTML = '';
		let opt = document.createElement('option');
		opt.disabled = true;
		opt.selected = true;
		opt.textContent = 'Searching . . .';
		select.appendChild(opt);
	}

	function search(){
		let term = filter_input.value.trim();
		if(!term){
			select.innerHTML = placeholder_html;
			return;
		}
		showSearching();
		let url = search_url + '?term=' + encodeURIComponent(term) + '&reference=' + encodeURIComponent(reference) + '&limit=' + pageSize;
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

	return {
		select: select,
		searchUrl: search_url,
		reference: reference,
		pageSize: pageSize,
		buildOption: buildOption
	};
}
