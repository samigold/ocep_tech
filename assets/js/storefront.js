//Storefront behaviour: cart, ordering, search, filters, pages, hero slider and product photos.
//Store settings come from the "store" object that index.php prints. tSep() is in somefunctions.js.

var cartobject = []
var currentcategory = ""
var currentpage = 1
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
	$("#cartcount").text(cartobject.length)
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
					$("<button type='button' class='removeitem'>").attr("aria-label", store.labels.remove + " " + item.title).html("<svg viewBox='0 0 24 24' aria-hidden='true'><path d='M5 7h14M10 7V4.5h4V7M7 7l1 13h8l1-13'/></svg>")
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
		next = $(".cartempty .cta")
	next.trigger("focus")
})

$(".clearcart").on("click", function(){
	cartobject = []
	cartchanged()
	$(".cartempty .cta").trigger("focus")
})

/* ---------- Dialogs ---------- */

function closedialog(dialog){
	if(dialog.id != "cartui" || calmmotion){
		dialog.close()
		return
	}
	dialog.classList.add("closing")
	setTimeout(function(){
		dialog.classList.remove("closing")
		dialog.close()
	}, 190)
}

$("#cartbutton, .viewcart").on("click", function(){
	document.getElementById("cartui").showModal()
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

/* ---------- Search, categories and pages ---------- */

function markcategory(category){
	currentcategory = category
	$("button.pill").each(function(){
		var active = $(this).attr("data-category") == category
		$(this).toggleClass("active", active).attr("aria-pressed", active)
	})
}

function marksearch(keyword){
	$("#quicksearch").val(keyword)
	$(".searchbox").toggleClass("hastext", keyword != "")
}

//Show one page of the products that match both the category and the search text
function showproducts(){
	var keyword = $("#quicksearch").val().trim().toLowerCase()
	var cards = $("#allproducts .filmblock")
	var matches = cards.filter(function(){
		var card = $(this)
		var category = card.find(".categoryname").text()
		var text = (category + " " + card.find(".realproducttitle").text() + " " + card.find(".searchtext").text()).toLowerCase()
		return (currentcategory == "" || category == currentcategory) && text.indexOf(keyword) > -1
	})
	var pages = Math.max(1, Math.ceil(matches.length / store.pagesize))
	currentpage = Math.min(Math.max(currentpage, 1), pages)
	var first = (currentpage - 1) * store.pagesize
	
	cards.hide()
	matches.slice(first, first + store.pagesize).show()
	if(cards.length > 0)
		$("#noproducts").toggle(matches.length == 0)
	
	drawpager(pages)
	$(".pagersummary").prop("hidden", pages < 2)
		.text((first + 1) + "\u2013" + Math.min(first + store.pagesize, matches.length) + " " + store.labels.of + " " + matches.length)
}

//Page numbers to show: the first, the last and those around the current one. 0 stands for a gap.
function pagenumbers(pages){
	var numbers = []
	for(var n = 1; n <= pages; n++){
		if(pages <= 7 || n == 1 || n == pages || Math.abs(n - currentpage) <= 1)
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
	
	pager.append(arrow(currentpage - 1, store.labels.previouspage, "m14 7-5 5 5 5"))
	pagenumbers(pages).forEach(function(n){
		if(n == 0)
			pager.append($("<span class='pagegap' aria-hidden='true'>").text("\u2026"))
		else
			pager.append(pagelink(n).text(n).attr("aria-label", store.labels.page + " " + n).attr("aria-current", n == currentpage ? "page" : null))
	})
	pager.append(arrow(currentpage + 1, store.labels.nextpage, "m10 7 5 5-5 5"))
}

//The address remembers the search or category and the page, for example #filtercat=Laptops&page=2
function pageaddress(page){
	var parts = []
	var keyword = $("#quicksearch").val().trim()
	if(currentcategory != "")
		parts.push("filtercat=" + encodeURIComponent(currentcategory))
	if(keyword != "")
		parts.push("search=" + encodeURIComponent(keyword))
	if(page > 1)
		parts.push("page=" + page)
	return location.pathname + location.search + (parts.length > 0 ? "#" + parts.join("&") : "")
}

//Splits only at "&" followed by a known name, because older links can hold a category with a plain "&"
function readaddress(){
	var category = "", keyword = "", page = 1
	location.hash.slice(1).split(/&(?=(?:filtercat|search|page)=)/).forEach(function(part){
		var name = part.split("=")[0]
		var value = part.slice(name.length + 1)
		try{
			value = decodeURIComponent(value)
		}catch(e){
			//Not encoded: use it as it is
		}
		if(name == "filtercat")
			category = value == "all" ? "" : value
		else if(name == "search")
			keyword = value
		else if(name == "page")
			page = parseInt(value) || 1
	})
	markcategory(category)
	marksearch(keyword)
	currentpage = page
	showproducts()
}

$("#searchform").on("submit", function(event){
	event.preventDefault()
	var keyword = $("#quicksearch").val().trim()
	if(!store.ishome && keyword != "")
		location.href = store.baseurl + "#search=" + encodeURIComponent(keyword)
})

if(store.ishome){
	$("#quicksearch").on("input", function(){
		marksearch($(this).val())
		currentpage = 1
		showproducts()
		history.replaceState(null, "", pageaddress(1))
	})
	$(".searchclear").on("click", function(){
		$("#quicksearch").val("").trigger("input").trigger("focus")
	})
	$("button.pill").on("click", function(){
		markcategory($(this).attr("data-category"))
		currentpage = 1
		showproducts()
		history.pushState(null, "", pageaddress(1))
	})
	$(".pager").on("click", "a", function(event){
		//Leave "open in new tab" to the browser
		if(event.ctrlKey || event.metaKey || event.shiftKey)
			return
		event.preventDefault()
		currentpage = parseInt($(this).attr("data-page"))
		history.pushState(null, "", pageaddress(currentpage))
		showproducts()
		$("#allproducts")[0].focus({ preventScroll : true })
		$(".categories")[0].scrollIntoView({ behavior : calmmotion ? "auto" : "smooth" })
	})
	$(window).on("popstate", readaddress)
	readaddress()
}

/* ---------- Hero slider ---------- */

if($("#firstthree").length > 0){
	//The knob slides along the ring to the photo that is showing
	$("#firstthree").on("beforeChange", function(event, slick, from, to){
		$(".stops").attr("data-at", to).find(".stop").each(function(n){
			$(this).attr("aria-current", n == to)
		})
		$(".knob").text("0" + (to + 1))
	}).slick({
		autoplaySpeed: 6000,
		autoplay: !calmmotion,
		infinite: true,
		fade: true,
		arrows: false,
	})
	$(".stop").on("click", function(){
		$("#firstthree").slick("slickGoTo", $(this).index())
	})
	$(".stops").on("mouseenter focusin", function(){
		$("#firstthree").slick("slickPause")
	})
}

/* ---------- Product photos ---------- */

//The knob moves from the top of the ring's left side (first photo) to the bottom (last photo)
function showphoto(n){
	var thumbs = $(".thumb")
	thumbs.each(function(i){
		$(this).attr("aria-current", i == n)
	})
	$("#mainphoto").attr("src", thumbs.eq(n).find("img").attr("src"))
	var reach = Math.min(38, 13 * (thumbs.length - 1))
	var angle = thumbs.length > 1 ? reach - 2 * reach * n / (thumbs.length - 1) : 0
	$(".gallery .knob").text((n < 9 ? "0" : "") + (n + 1)).css("--at", angle + "deg")
}

if($(".thumb").length > 0){
	showphoto(0)
	$(".thumb").on("click", function(){
		showphoto($(this).index())
	})
}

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
