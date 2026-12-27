//Storefront behaviour: cart, ordering, search, filters, sorting, pages, product rows and photos.
//Store settings come from the "store" object that index.php prints. tSep() is in somefunctions.js.

var cartobject = []
var calmmotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches

function money(amount){
	return store.currency + tSep(amount.toFixed(store.decimals))
}

/* ---------- Cart data ---------- */

function savedata(){
	localStorage.setItem(store.storagekey, JSON.stringify(cartobject))
}

function loaddata(){
	try{
		var saved = JSON.parse(localStorage.getItem(store.storagekey))
		cartobject = Array.isArray(saved) ? saved : []
	}catch(e){
		cartobject = []
	}
	cartobject.forEach(function(item){
		item.price = parseFloat(item.price) || 0
		if(!(item.quantity > 0))
			item.quantity = 1
	})
}

//Save, then update everything on the page that shows the cart
function cartchanged(){
	savedata()
	showcart()
}

function showcart(){
	$("#cartcount").text(cartobject.length).toggle(cartobject.length > 0)
	$("#carttabcount").text(cartobject.length)
	syncproducts()
	rendercart()
}

function changequantity(i, change){
	cartobject[i].quantity += change
	if(cartobject[i].quantity < 1)
		cartobject.splice(i, 1)
	cartchanged()
}

/* ---------- Products: cards and the product page ---------- */

//Name (with the chosen option), price and photo a product would add to the cart
function readproduct(product){
	var option = product.find(".productoptions option:selected").text()
	return {
		id : 0,
		title : product.find(".realproducttitle").text() + (option != "" ? " - " + option : ""),
		price : parseFloat(product.find(".thiscurrentprice").text()),
		quantity : 1,
		image : product.find(".prodimage").text(),
		notes : "",
	}
}

//Position of a product in the cart, or -1
function findincart(product){
	var wanted = readproduct(product)
	return cartobject.findIndex(function(item){
		return item.title == wanted.title && item.price == wanted.price
	})
}

//Products already in the cart show - 1 + instead of the add button
function syncproducts(){
	$("[data-product]").each(function(){
		var i = findincart($(this))
		$(this).find(".addbutton").toggle(i < 0)
		$(this).find(".stepper").css("display", i < 0 ? "none" : "flex")
		$(this).find(".viewcart").toggle(i >= 0)
		$(this).find(".buynow").toggle(i < 0)
		if(i >= 0)
			$(this).find(".stepcount").text(cartobject[i].quantity)
	})
}

//Turn the saved options into a menu. Broken options are ignored, so the product can still be sold.
function showoptions(){
	$(".productoptions").each(function(n){
		var box = $(this)
		var saved = box.text().trim()
		box.empty()
		try{
			var group = JSON.parse(saved)[0]
			var menu = $("<select>").attr("id", "productoption" + n)
			group.options.forEach(function(option){
				menu.append($("<option>").val(option.price).text(option.title))
			})
		}catch(e){
			return
		}
		if(group.options.length == 0)
			return
		box.append($("<label class='poptionname'>").attr("for", "productoption" + n).text(group.title), menu).prop("hidden", false)
		chooseoption(menu)
	})
}

function chooseoption(menu){
	var product = menu.closest("[data-product]")
	var price = parseFloat(menu.val())
	product.find(".thiscurrentprice").text(price)
	product.find(".thiscurrentpricedisplay").text(money(price))
}

//The product photo travels to the cart button
function flytocart(photo){
	var cart = document.getElementById("cartbutton")
	if(!photo || !photo.animate || calmmotion)
		return
	var from = photo.getBoundingClientRect(), to = cart.getBoundingClientRect()
	var copy = photo.cloneNode()
	copy.removeAttribute("id")
	copy.className = "flyingphoto"
	copy.style.cssText = "left:" + from.left + "px;top:" + from.top + "px;width:" + from.width + "px;height:" + from.height + "px"
	document.body.appendChild(copy)
	var x = to.left + to.width / 2 - from.left - from.width / 2
	var y = to.top + to.height / 2 - from.top - from.height / 2
	copy.animate([
		{ transform : "none", opacity : 1 },
		{ transform : "translate(" + x * .35 + "px," + y * .7 + "px) scale(.45)", opacity : 1, offset : .55 },
		{ transform : "translate(" + x + "px," + y + "px) scale(.08)", opacity : .4 }
	], { duration : 600, easing : "cubic-bezier(.4,0,.3,1)" }).onfinish = function(){
		copy.remove()
		cart.animate([{ transform : "scale(1)" }, { transform : "scale(1.12)" }, { transform : "scale(1)" }], 260)
	}
}

$(document).on("click", "[data-product] .addbutton", function(){
	var product = $(this).closest("[data-product]")
	cartobject.push(readproduct(product))
	cartchanged()
	product.find(".stepup").trigger("focus")
	flytocart(product.find("[data-photo]")[0])
})

$(document).on("click", "[data-product] .stepup, [data-product] .stepdown", function(){
	var product = $(this).closest("[data-product]")
	var i = findincart(product)
	if(i < 0)
		return
	changequantity(i, $(this).hasClass("stepup") ? 1 : -1)
	if(findincart(product) < 0)
		product.find(".addbutton").trigger("focus")
})

$(document).on("change", ".productoptions select", function(){
	chooseoption($(this))
	syncproducts()
})

/* ---------- Cart panel ---------- */

function carttotal(){
	return cartobject.reduce(function(sum, item){
		return sum + item.price * item.quantity
	}, 0)
}

function rendercart(){
	$("#cartui").toggleClass("isempty", cartobject.length == 0)
	$("#carttotal").text(money(carttotal()))
	
	var list = $("#cartitems").empty()
	cartobject.forEach(function(item, i){
		var line = $("<li class='cartitem'>").attr("data-line", i)
		var stepper = $("<div class='stepper' role='group' style='display: flex;'>").attr("aria-label", item.title).append(
			$("<button type='button' class='stepdown'>").attr("aria-label", store.labels.removeone).html("<svg viewBox='0 0 24 24' aria-hidden='true'><path d='M6 12h12'/></svg>"),
			$("<span class='stepcount'>").text(item.quantity),
			$("<button type='button' class='stepup'>").attr("aria-label", store.labels.addone).html("<svg viewBox='0 0 24 24' aria-hidden='true'><path d='M6 12h12M12 6v12'/></svg>")
		)
		line.append(
			$("<img alt=''>").attr("src", store.baseurl + item.image),
			$("<div>").append(
				$("<h3>").text(item.title),
				$("<div class='itemprice'>").text(money(item.price)),
				$("<div class='itemrow'>").append(
					stepper,
					$("<span class='price'>").text(money(item.price * item.quantity)),
					$("<button type='button' class='removeitem'>").attr("aria-label", store.labels.remove + " " + item.title).text(store.labels.remove)
				)
			)
		)
		list.append(line)
	})
}

$("#cartitems").on("click", "button", function(){
	var line = parseInt($(this).closest(".cartitem").attr("data-line"))
	var action = this.className
	var linesbefore = cartobject.length
	changequantity(line, action == "stepup" ? 1 : action == "stepdown" ? -1 : -cartobject[line].quantity)
	
	//The list was redrawn, so put the keyboard focus back in a sensible place
	var next = cartobject.length == linesbefore ? $(".cartitem").eq(line).find("." + action) : $(".cartitem").eq(Math.min(line, cartobject.length - 1)).find(".removeitem")
	if(next.length == 0)
		next = $(".cartempty .button")
	next.trigger("focus")
})

$(".clearcart").on("click", function(){
	cartobject = []
	cartchanged()
	$(".cartempty .button").trigger("focus")
})

/* ---------- Dialogs ---------- */

function closedialog(dialog){
	if(!dialog.classList.contains("drawer") || calmmotion){
		dialog.close()
		return
	}
	dialog.classList.add("closing")
	setTimeout(function(){
		dialog.classList.remove("closing")
		dialog.close()
	}, 190)
}

function opencart(){
	showtab("cart")
	document.getElementById("cartui").showModal()
}

$("#cartbutton, .viewcart").on("click", opencart)

//Buy it now: one step to the order form
$(".buynow").on("click", function(){
	cartobject.push(readproduct($(this).closest("[data-product]")))
	cartchanged()
	opencart()
})

$("#menubutton").on("click", function(){
	document.getElementById("menu").showModal()
})

$("#menu nav a").on("click", function(){
	document.getElementById("menu").close()
})

/* ---------- Cart tabs and recently viewed products ---------- */

var viewedkey = store.storagekey + "-viewed"

function loadviewed(){
	try{
		var saved = JSON.parse(localStorage.getItem(viewedkey))
		return Array.isArray(saved) ? saved : []
	}catch(e){
		return []
	}
}

function showtab(name){
	$("#carttab").attr({ "aria-selected" : name == "cart", tabindex : name == "cart" ? 0 : -1 })
	$("#viewedtab").attr({ "aria-selected" : name == "viewed", tabindex : name == "viewed" ? 0 : -1 })
	$("#cartview").prop("hidden", name != "cart")
	$("#viewedview").prop("hidden", name != "viewed")
	if(name != "viewed")
		return
	var items = loadviewed()
	$(".viewedempty").toggle(items.length == 0)
	var list = $("#vieweditems").empty()
	items.forEach(function(item){
		list.append($("<li>").append($("<a>").attr("href", store.baseurl + "?post=" + encodeURIComponent(item.id)).append(
			$("<img alt=''>").attr("src", store.baseurl + item.image),
			$("<span>").append($("<strong>").text(item.title), $("<span>").text(money(parseFloat(item.price) || 0)))
		)))
	})
}

$(".carttabs button").on("click", function(){
	showtab(this.id == "viewedtab" ? "viewed" : "cart")
}).on("keydown", function(event){
	if(event.key == "ArrowRight" || event.key == "ArrowLeft"){
		showtab(this.id == "viewedtab" ? "cart" : "viewed")
		$(".carttabs [aria-selected=true]").trigger("focus")
	}
})

//Remember the product on this page, newest first
$(".product").each(function(){
	var product = readproduct($(this))
	var id = $(this).attr("data-id")
	var items = loadviewed().filter(function(item){
		return item && item.id != id
	})
	items.unshift({ id : id, title : $(this).find(".realproducttitle").text(), price : product.price, image : product.image })
	localStorage.setItem(viewedkey, JSON.stringify(items.slice(0, 10)))
})

$("dialog").on("click", function(event){
	//A click on the dialog itself is a click outside its content
	if(event.target == this || $(event.target).closest("[data-close]").length > 0)
		closedialog(this)
})

/* ---------- Ordering ---------- */

function ordermessage(){
	var today = new Date()
	var datetime = today.getFullYear() + "-" + (today.getMonth() + 1) + "-" + today.getDate() + " " + today.getHours() + ":" + today.getMinutes() + ":" + today.getSeconds()
	var plainmoney = function(amount){
		return store.currency + " " + amount.toFixed(store.decimals)
	}
	
	var message = "ORDER ID: " + (Math.floor(Math.random() * 9000) + 1000) + "/" + datetime + "\nDATE: " + today + "\n"
	cartobject.forEach(function(item){
		message += "- " + item.title + " x " + item.quantity + " = " + plainmoney(item.price * item.quantity) + "\n"
	})
	message += store.labels.total + " = " + plainmoney(carttotal()) + "\n"
	message += store.labels.name + ": " + $("#cdname").val().trim() + "\n"
	message += store.labels.mobile + ": " + $("#cdmobile").val().trim() + "\n"
	message += store.labels.address + ": " + $("#cdaddress").val().trim() + "\n"
	message += store.labels.method + ": " + $("#cdmethod").val() + "\n"
	message += "ORDER NOTES: " + $("#cartordernotes").val()
	return message
}

function checkfield(field){
	var empty = field.val().trim() == ""
	field.attr("aria-invalid", empty)
	$("#" + field.attr("id") + "error").prop("hidden", !empty)
	return !empty
}

$("#orderform").on("input", "[aria-invalid=true]", function(){
	checkfield($(this))
})

$("#orderform").on("submit", function(event){
	event.preventDefault()
	if(cartobject.length == 0)
		return
	var missing = $(this).find("[required]").filter(function(){
		return !checkfield($(this))
	})
	if(missing.length > 0){
		missing.first().trigger("focus")
		return
	}
	
	//Open the window during the click, because browsers block windows opened later
	var chat = window.open("", "_blank")
	var message = ordermessage()
	$.ajax({ url : store.baseurl + "ordernotes.php", method : "POST", data : { message : message }, timeout : 8000 }).always(function(){
		var address = "https://wa.me/" + store.whatsapp + "?text=" + encodeURIComponent(message.replaceAll("&", "and"))
		if(chat)
			chat.location.href = address
		else
			location.href = address
	})
})

/* ---------- Search, categories, filters, sorting and pages ---------- */

//What the product list is showing. "all" means the full list was opened from a link.
var view = { category : "", all : false, keyword : "", min : "", max : "", sale : false, sort : "", page : 1 }

function browsing(){
	return view.category != "" || view.all || view.keyword != "" || view.page > 1
}

//Show one page of the products that match the category, search text and filters
function showproducts(){
	var keyword = view.keyword.toLowerCase()
	var cards = $("#allproducts .filmblock")
	var matches = cards.filter(function(){
		var card = $(this)
		var category = card.find(".categoryname").text()
		var price = parseFloat(card.attr("data-price"))
		var text = (category + " " + card.find(".realproducttitle").text() + " " + card.find(".searchtext").text()).toLowerCase()
		return (view.category == "" || category == view.category) && text.indexOf(keyword) > -1
			&& (view.min == "" || price >= view.min) && (view.max == "" || price <= view.max)
			&& (!view.sale || card.is("[data-sale]"))
	}).get()
	
	matches.sort(function(a, b){
		if(view.sort == "low")
			return $(a).attr("data-price") - $(b).attr("data-price")
		if(view.sort == "high")
			return $(b).attr("data-price") - $(a).attr("data-price")
		if(view.sort == "name")
			return $(a).find(".realproducttitle").text().localeCompare($(b).find(".realproducttitle").text(), undefined, { numeric : true })
		return $(a).data("order") - $(b).data("order")
	})
	$("#allproducts").append(matches)
	
	var pages = Math.max(1, Math.ceil(matches.length / store.pagesize))
	view.page = Math.min(Math.max(view.page, 1), pages)
	var first = (view.page - 1) * store.pagesize
	cards.hide()
	$(matches.slice(first, first + store.pagesize)).show()
	if(cards.length > 0)
		$("#noproducts").toggle(matches.length == 0)
	
	drawpager(pages)
	$(".pagersummary").prop("hidden", pages < 2)
		.text((first + 1) + "\u2013" + Math.min(first + store.pagesize, matches.length) + " " + store.labels.of + " " + matches.length)
	$(".found").text(matches.length + " " + store.labels.products)
	showheading()
}

//Title, breadcrumbs, menu and controls that belong to the current view
function showheading(){
	document.documentElement.classList.toggle("browsing", browsing())
	var title = view.category != "" ? view.category : store.labels.allproducts
	if(view.keyword != "")
		title = store.labels.results + " \u201c" + view.keyword + "\u201d"
	$("#collectiontitle").text(title)
	$(".watermark").text(view.category != "" ? view.category : store.labels.allproducts)
	$("#crumb").text(title == store.labels.allproducts ? "" : title)
	$(".mainnav a").each(function(){
		var current = view.category != "" && $(this).attr("data-category") == view.category
		$(this).toggleClass("current", current).attr("aria-current", current ? "page" : null)
	})
	$("#filtercategory").val(view.category)
	$("#sort").val(view.sort)
	$("#saleonly").prop("checked", view.sale)
	//Leave a price alone while it is being typed
	$("#minprice:not(:focus)").val(view.min)
	$("#maxprice:not(:focus)").val(view.max)
	$("#quicksearch:not(:focus)").val(view.keyword)
	var filters = (view.min != "") + (view.max != "") + view.sale
	$("#filtercount").text(filters).prop("hidden", filters == 0)
}

//Page numbers to show: the first, the last and those around the current one. 0 stands for a gap.
function pagenumbers(pages){
	var numbers = []
	for(var n = 1; n <= pages; n++){
		if(pages <= 7 || n == 1 || n == pages || Math.abs(n - view.page) <= 1)
			numbers.push(n)
		else if(numbers[numbers.length - 1] != 0)
			numbers.push(0)
	}
	return numbers
}

function drawpager(pages){
	var pager = $(".pager").empty().prop("hidden", pages < 2)
	if(pages < 2)
		return
	
	function arrow(page, label, path){
		var icon = "<svg viewBox='0 0 24 24' aria-hidden='true'><path d='" + path + "'/></svg>"
		//At the first and last page the arrow stays in place but is not a link
		return page < 1 || page > pages ? $("<span class='pagelink off' aria-hidden='true'>").html(icon) : pagelink(page).attr("aria-label", label).html(icon)
	}
	function pagelink(page){
		return $("<a class='pagelink'>").attr({ href : pageaddress(page), "data-page" : page })
	}
	
	pager.append(arrow(view.page - 1, store.labels.previouspage, "m14 7-5 5 5 5"))
	pagenumbers(pages).forEach(function(n){
		if(n == 0)
			pager.append($("<span class='pagegap' aria-hidden='true'>").text("\u2026"))
		else
			pager.append(pagelink(n).text(n).attr("aria-label", store.labels.page + " " + n).attr("aria-current", n == view.page ? "page" : null))
	})
	pager.append(arrow(view.page + 1, store.labels.nextpage, "m10 7 5 5-5 5"))
}

//The address remembers the view, for example #filtercat=Laptops&sort=low&page=2
function pageaddress(page){
	var parts = []
	function add(name, value){
		if(value !== "")
			parts.push(name + "=" + encodeURIComponent(value))
	}
	add("filtercat", view.category != "" ? view.category : view.all ? "all" : "")
	add("search", view.keyword)
	add("min", view.min)
	add("max", view.max)
	add("sale", view.sale ? "1" : "")
	add("sort", view.sort)
	add("page", page > 1 ? page : "")
	return location.pathname + location.search + (parts.length > 0 ? "#" + parts.join("&") : "")
}

//Splits only at "&" followed by a known name, because older links can hold a category with a plain "&"
function readaddress(){
	view = { category : "", all : false, keyword : "", min : "", max : "", sale : false, sort : "", page : 1 }
	location.hash.slice(1).split(/&(?=(?:filtercat|search|min|max|sale|sort|page)=)/).forEach(function(part){
		var name = part.split("=")[0]
		var value = part.slice(name.length + 1)
		try{
			value = decodeURIComponent(value)
		}catch(e){
			//Not encoded: use it as it is
		}
		if(name == "filtercat"){
			view.all = value == "all"
			view.category = value == "all" ? "" : value
		}else if(name == "search")
			view.keyword = value.trim()
		else if(name == "min" || name == "max")
			view[name] = isNaN(parseFloat(value)) ? "" : parseFloat(value)
		else if(name == "sale")
			view.sale = value == "1"
		else if(name == "sort")
			view.sort = ["low", "high", "name"].indexOf(value) > -1 ? value : ""
		else if(name == "page")
			view.page = parseInt(value) || 1
	})
	showproducts()
}

//After a filter changes: back to page 1, and update the address
function viewchanged(newentry){
	view.page = 1
	showproducts()
	history[newentry ? "pushState" : "replaceState"](null, "", pageaddress(1))
}

$("#searchbutton, .searchclose").on("click", function(){
	var open = this.id == "searchbutton" && $("#searchform").prop("hidden")
	$("#searchform").prop("hidden", !open)
	$("#searchbutton").attr("aria-expanded", open)
	$(open ? "#quicksearch" : "#searchbutton").trigger("focus")
})

$("#searchform").on("submit", function(event){
	event.preventDefault()
	var keyword = $("#quicksearch").val().trim()
	if(!store.ishome && keyword != "")
		location.href = store.baseurl + "#search=" + encodeURIComponent(keyword)
})

if(store.ishome){
	$("#allproducts .filmblock").each(function(n){
		$(this).data("order", n)
	})
	
	$("#quicksearch").on("input", function(){
		view.keyword = $(this).val().trim()
		viewchanged(false)
		scrollTo(0, 0)
	})
	
	$("#filterbutton").on("click", function(){
		var open = $("#filters").prop("hidden")
		$("#filters").prop("hidden", !open)
		$(this).attr("aria-expanded", open)
	})
	$("#filters").on("submit", function(event){
		event.preventDefault()
	})
	$("#filtercategory").on("change", function(){
		view.all = view.all || view.category != ""
		view.category = $(this).val()
		viewchanged(true)
	})
	$("#minprice, #maxprice").on("input", function(){
		var price = parseFloat($(this).val())
		view[this.id == "minprice" ? "min" : "max"] = isNaN(price) ? "" : price
		viewchanged(false)
	})
	$("#saleonly").on("change", function(){
		view.sale = this.checked
		viewchanged(false)
	})
	$("#clearfilters").on("click", function(){
		view.min = view.max = ""
		view.sale = false
		viewchanged(false)
	})
	$("#sort").on("change", function(){
		view.sort = $(this).val()
		viewchanged(false)
	})
	
	$(".pager").on("click", "a", function(event){
		//Leave "open in new tab" to the browser
		if(event.ctrlKey || event.metaKey || event.shiftKey)
			return
		event.preventDefault()
		view.page = parseInt($(this).attr("data-page"))
		history.pushState(null, "", pageaddress(view.page))
		showproducts()
		$("#allproducts")[0].focus({ preventScroll : true })
		$("#collection")[0].scrollIntoView({ behavior : calmmotion ? "auto" : "smooth" })
	})
	
	//Category links only change the part after "#", so the page stays open and starts again from the top
	$(document).on("click", "a[href*='#filtercat=']", function(event){
		if(event.ctrlKey || event.metaKey || event.shiftKey)
			return
		$(".morenav").prop("open", false)
		setTimeout(function(){
			scrollTo(0, 0)
		}, 0)
	})
	$(window).on("popstate", readaddress)
	readaddress()
}

/* ---------- Rows that scroll sideways ---------- */

var autoslide = !calmmotion

$(".productrow, .hero").each(function(){
	var row = $(this)
	var hero = row.hasClass("hero")
	var wait = hero ? 5000 : 7000
	var nextslide = Date.now() + wait
	var onscreen = false
	var track = row.find(".track")[0]
	function showarrows(){
		var end = track.scrollWidth - track.clientWidth
		row.find(".arrows").toggle(end > 2)
		row.find(".pausebutton").toggle(end > 2 && !calmmotion)
		row.find("[data-scroll='-1']").prop("disabled", track.scrollLeft < 2)
		row.find("[data-scroll='1']").prop("disabled", track.scrollLeft > end - 2)
	}
	row.find("[data-scroll]").on("click", function(){
		track.scrollBy({ left : $(this).attr("data-scroll") * track.clientWidth, behavior : calmmotion ? "auto" : "smooth" })
	})
	track.addEventListener("scroll", showarrows, { passive : true })
	new ResizeObserver(showarrows).observe(track)
	showarrows()
	
	//Move on by itself: the slider one photo, a row one product, and back to the start after the last
	new IntersectionObserver(function(entries){
		onscreen = entries[entries.length - 1].isIntersecting
		nextslide = Date.now() + wait
	}, { threshold : .5 }).observe(track)
	
	//Someone who uses the row gets extra time before it moves again
	row.on("pointerdown keydown wheel touchmove", function(){
		nextslide = Date.now() + 10000
	})
	
	function inuse(){
		return (matchMedia("(hover: hover)").matches && row[0].matches(":hover")) || row[0].querySelector(":focus-visible, select:focus")
	}
	
	setInterval(function(){
		if(!autoslide || !onscreen || document.hidden || document.querySelector("dialog[open]") || inuse()){
			nextslide = Math.max(nextslide, Date.now() + 2000)
			return
		}
		var end = track.scrollWidth - track.clientWidth
		if(Date.now() < nextslide || end < 3)
			return
		nextslide = Date.now() + wait
		var step = track.children[1].offsetLeft - track.children[0].offsetLeft
		track.scrollTo({ left : track.scrollLeft > end - 2 ? 0 : track.scrollLeft + step, behavior : "smooth" })
	}, 500)
})

//The pause button stops every slider and row on the page
$(".pausebutton").on("click", function(){
	autoslide = !autoslide
	$(this).toggleClass("paused", !autoslide).attr("aria-label", autoslide ? store.labels.pause : store.labels.play)
})

/* ---------- Product photos ---------- */

function showphoto(n){
	var thumbs = $(".thumb")
	thumbs.each(function(i){
		$(this).attr("aria-current", i == n)
	})
	$("#mainphoto").attr("src", thumbs.eq(n).find("img").attr("src"))
}

$(".thumb").on("click", function(){
	showphoto($(this).index())
})

$("#openphoto").on("click", function(){
	$("#photoviewer img").attr("src", $("#mainphoto").attr("src"))
	document.getElementById("photoviewer").showModal()
})

/* ---------- Start ---------- */

showoptions()
loaddata()
showcart()

//Keep other open tabs in step
$(window).on("storage pageshow", function(){
	loaddata()
	showcart()
})
