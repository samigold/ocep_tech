<?php



include("config.php");
include("functions.php");
include("uilang.php");

$deccount = 2;
if($cfg->disabledecimals == 1)
    $deccount = 0;

//The homepage uses the new design (assets/css/storefront.css). Product pages still use style.php.
$ishome = !isset($_GET["post"]);
$postid = "";
$row = null;
$postdate = "";

//Escape text for HTML without double-encoding entities that are already stored
function esc($text){
	return htmlspecialchars((string)$text, ENT_QUOTES, "UTF-8", false);
}

//Product picture path, falling back to the default image
function productimage($row){
	return $row["picture"] == "" ? "images/defaultimg.jpg" : "pictures/" . $row["picture"];
}

//Plain-text start of a product description
function summary($html, $length){
	$text = trim(html_entity_decode(strip_tags((string)$html), ENT_QUOTES, "UTF-8"));
	if(preg_match("/^.{" . $length . "}(?=.)/us", $text, $match))
		$text = rtrim($match[0]) . "...";
	return $text;
}

//Current price, with the old price struck through when discounted
function pricehtml($row){
	global $currencysymbol, $deccount;
	if($row["discountprice"] != 0)
		return "<span class='price'>" . $currencysymbol . number_format($row["discountprice"], $deccount) . "</span> <del class='oldprice'>" . $currencysymbol . number_format($row["normalprice"], $deccount) . "</del>";
	return "<span class='price'>" . $currencysymbol . number_format($row["normalprice"], $deccount) . "</span>";
}

$arrowicon = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 17 17 7M8 7h9v9"/></svg>';


if($websitetitle == ""){
	?>
	Welcome! Open this page once again. If you still see this message, it means you did not set up the configuration correctly in config.php file.
	<?php
}else{
	
	?>
	
	
	<!DOCTYPE html>
	<html>
		<head>
			
			<?php
			
			if(isset($_GET["post"])){
				$postid = mysqli_real_escape_string($connection, $_GET["post"]);
				$sql = "SELECT * FROM $tableposts WHERE postid = '$postid'";
				$result = mysqli_query($connection, $sql);
				if($result){
					$title = shorten_text(mysqli_fetch_assoc($result)["title"], 40, ' ...', false) . " - " . $websitetitle;
				}
				?>
				
				<?php
			}else if(isset($_GET["category"])){
				$title = urldecode($_GET["category"]) . " - " . $websitetitle;
			}else if(isset($_GET["search"])){
				$title = urldecode($_GET["search"]) . " - " . $websitetitle;
			}else{
				$title = $websitetitle;
			}
			
			?>
			
			<?php
							
					
							if($postid != ""){
								$sql = "SELECT * FROM  $tableposts WHERE postid = '$postid'";
								$result = mysqli_query($connection, $sql);
								if(mysqli_num_rows($result) == 0){
									echo "<p>" .uilang("Nothing found"). "</p>";
								}else{
									$row = mysqli_fetch_assoc($result);
									
									$picture = $row["picture"];
									$picturefile = $row["picture"];
									
									if($picture != ""){
										$picturefile = "pictures/" . $picture;
										$picture = $baseurl . "pictures/" . $picture;
									}else{
										$picturefile = "images/defaultimg.jpg";
										$picture = $baseurl . "images/defaultimg.jpg";
									}
								}
							    
							}
									if($row){
										$mil = $row["time"];
										$seconds = $mil / 1000;
										$postdate = date("d-m-Y", $seconds);
									}
									?>
			
			<title><?php echo $title ?></title>
			
			<meta charset="utf-8">
			<meta http-equiv="Pragma" content="no-cache" />
			<meta http-equiv="Expires" content="0" />
			<meta http-equiv="x-ua-compatible" content="ie=edge">
			<?php if(!$ishome){ ?>
			<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
			<?php } ?>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
			<?php if($ishome){ ?>
			<meta property="og:title" content="<?php echo esc($websitetitle) ?>">
			<meta property="og:description" content="<?php echo esc(trim(strip_tags($about))) ?>">
			<meta property="og:image" content="<?php echo $baseurl . ($logo != "" ? "pictures/" . $logo : "images/logo.png") ?>">
			<?php } else { ?>
            <meta property="og:title" content="<?php echo $row["title"] ?>">
            <meta property="og:description" content="Your post description goes here.">
            <meta property="og:image" content="<?php echo $picture;?>">
			<?php } ?>
			<link rel="shortcut icon" href="<?php echo $baseurl ?>favicon.ico" type="image/x-icon">
			<link rel="icon" href="<?php echo $baseurl ?>favicon.ico" type="image/x-icon">
			
			<script src="jquery.min.js"></script>
			<?php if(!$ishome){ ?>
			<link href="https://fonts.googleapis.com/css2?family=Dosis:wght@300&display=swap" rel="stylesheet">
			<?php } ?>
			<link rel="stylesheet" type="text/css" href="<?php echo $baseurl ?>assets/css/font-awesome.css">
			<link rel="stylesheet" type="text/css" href="<?php echo $baseurl ?>slick/slick.css"/>
			<link rel="stylesheet" type="text/css" href="<?php echo $baseurl ?>slick/slick-theme.css"/>
			<script type="text/javascript" src="<?php echo $baseurl ?>slick/slick.min.js"></script>
			<link rel="stylesheet" type="text/css" href="<?php echo $baseurl ?>sharingbuttons.css"/>
			<?php if($ishome){ ?>
			<link rel="stylesheet" type="text/css" href="<?php echo $baseurl ?>assets/css/storefront.css?v=<?php echo filemtime(__DIR__ . "/assets/css/storefront.css") ?>">
			<?php } else { include("style.php"); } ?>
			<script src="<?php echo $baseurl ?>somefunctions.js"></script>
		</head>
		<body>
			<?php
			$currentlogo = "images/logo.png";
			if($logo != "")
				$currentlogo = "pictures/" . $logo;
			
			if($ishome){
			?>
			<header class="topbar">
				<a class="brand" href="<?php echo $baseurl ?>">
					<img src="<?php echo $baseurl . $currentlogo ?>" alt="">
					<h1><?php echo esc($websitetitle) ?></h1>
				</a>
				<div class="searchbox" role="search">
					<input type="search" id="quicksearch" oninput="quicksearch()" placeholder="<?php echo uilang("Search") ?>..." aria-label="<?php echo uilang("Search") ?>" autocomplete="off">
					<button type="button" class="searchclear" onclick="clearSearchInput()" aria-label="<?php echo uilang("Clear search") ?>">
						<svg class="icon-search" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="6.5"/><path d="m16 16 4 4"/></svg>
						<svg class="icon-clear" viewBox="0 0 24 24" aria-hidden="true"><path d="m7 7 10 10M17 7 7 17"/></svg>
					</button>
				</div>
				<button type="button" id="cartbutton" onclick="showcartui()" aria-label="<?php echo uilang("Shopping Cart") ?>">
					<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 8h14l1 12H4L5 8Z"/><path d="M8.5 10.5V7a3.5 3.5 0 0 1 7 0v3.5"/></svg>
					<span id="cartcount" aria-live="polite">0</span>
				</button>
			</header>
			<?php } else { ?>
			<div id="header">
				<div>
					<div class="inlinecenterblock">
						<div>
							<a href="<?php echo $baseurl ?>"><img src="<?php echo $baseurl . $currentlogo ?>" style="height: 64px;"></a>
						</div>
						
					</div>
					
					<div class="inlinecenterblock">
						<h1 style="margin: 0px; font-size: 30px; color: <?php echo $maincolor ?>; font-weight: bold;"><a href="<?php echo $baseurl ?>"><?php echo $websitetitle ?></a></h1>
						<div style="font-size: 13px;"><?php echo $about ?></div>
					</div>
					
					<div class="inlinecenterblock floatright">
						<div style="border-radius: 50px; display: table; box-sizing: border-box; width: 100%; border: 2px solid <?php echo $maincolor ?>;">
							<div style="display: table-cell; width: 50px; text-align: center;">
								<i class="fa fa-search"></i>
							</div>
							<div style="display: table-cell">
								<input onkeyup="searchonhomepage()" id="quicksearch" placeholder="<?php echo uilang("Search") ?>..." style="border: none; background-color: inherit; outline: none; margin: 0px; padding: 10px;">
							</div>
							<div style="display: table-cell; width: 50px; text-align: center; cursor: pointer;" onclick="clearSearchInput()">
								<i class="fa fa-times-circle"></i>
							</div>
						</div>
					</div>
				</div>
			</div>
			<?php
			}
			
			//Post (single page)
			
			if(isset($_GET["post"])){
				?>
				<div class="section" id="categoriesbar">
					<div style="text-align: center; overflow: auto; white-space: nowrap;">
						<?php
						$sql = "SELECT * FROM $tablecategories ORDER BY category ASC";
						$result = mysqli_query($connection, $sql);
						if($result){
							?>
							<a href="<?php echo $baseurl ?>#filtercat=all"><div onclick="filtercategory('')" class="categoryblock" style="border: 1px solid <?php echo $maincolor ?>;padding: 10px; cursor: pointer;"><i class="fa fa-tag"></i> <?php echo uilang("All") ?></div></a>
							<?php
							while($row = mysqli_fetch_assoc($result)){
								?>
								<a href="<?php echo $baseurl ?>#filtercat=<?php echo $row["category"] ?>"><div onclick="filtercategory('<?php echo $row["category"] ?>')" class="categoryblock" style="border: 1px solid <?php echo $maincolor ?>;padding: 10px; cursor: pointer;"><i class="fa fa-tag"></i> <?php echo $row["category"] ?></div></a>
								<?php
							}
						}
						?>
					</div>
				</div>
				
				

				<div class="section">
					
										
					<div class="posttableblock">
						<div class="postcontent">
						
							<?php
							$postid = mysqli_real_escape_string($connection, $_GET["post"]);
							if($postid != ""){
								$sql = "SELECT * FROM  $tableposts WHERE postid = '$postid'";
								$result = mysqli_query($connection, $sql);
								if(mysqli_num_rows($result) == 0){
									echo "<p>" .uilang("Nothing found"). "</p>";
								}else{
									$row = mysqli_fetch_assoc($result);
									
									$picture = $row["picture"];
									$picturefile = $row["picture"];
									
									if($picture != ""){
										$picturefile = "pictures/" . $picture;
										$picture = $baseurl . "pictures/" . $picture;
									}else{
										$picturefile = "images/defaultimg.jpg";
										$picture = $baseurl . "images/defaultimg.jpg";
									}
									
									$mil = $row["time"];
									$seconds = $mil / 1000;
									$postdate = date("d-m-Y", $seconds);
									?>
							
									<div style="display: table; width: 100%;">
                                            <div class="producthalfbox leftphb">
                                                <div id="display_section">
                                                    <img id="display_image" src="<?php echo $picture ?>" style="cursor: pointer; width: 100%; border-radius: 5px;" <?php if($row["picture"] != "") { ?>onclick="showimage('pictures/<?php echo $row["picture"] ?>')"<?php } ?>>
                                                </div>
                                                <div id="moreimages" class="slideshow">
                                                    <?php
                                                    if($row["moreimages"] != ""){
                                                        $mimgs = explode(",", $row["moreimages"]);
                                                        for($i = 0; $i < count($mimgs); $i++){
                                                            if($mimgs[$i] != ""){
                                                                ?>
                                                                <img src="<?php echo $baseurl . $mimgs[$i] ?>" style="height: 64px; border-radius: 5px; cursor: pointer;" onclick="showimage('<?php echo $mimgs[$i] ?>')">
                                                                <?php
                                                            }
                                                        }
                                                    }
                                                    ?>
                                                </div>
                                            </div>
                                            
										<div class="producthalfbox">
											
											<?php
											$saleprice = $row["normalprice"];
											$oldprice = "";
											if($row["discountprice"] != 0){
												$saleprice = $row["discountprice"];
												$oldprice = "<span style='margin: 0px; margin-top: 20px; text-decoration: line-through; font-size: 20px; margin-right: 10px; color: gray;'>" . $currencysymbol . number_format($row["normalprice"], $deccount) . "</span>";
											}
											?>
											
											<h1><?php echo $row["title"] ?> <i class="fa fa-angle-double-right"></i> <?php echo $oldprice . $currencysymbol . number_format($saleprice, $deccount) ?></h1>
											
											<div>
												<?php echo $row["content"] ?>
											</div>
											
											<!-- Social Share Buttons-->
											<div style="font-size: 12px;">
												<?php
												if(isset($sharebuttonsoption))
													showSharer($baseurl . "?post=" . $row["postid"], $websitetitle, $sharebuttonsoption);
												?>
											</div>
											<br><br>
											
											<!-- Facebook Comments Plugin -->
											<?php 
											if($enablefacebookcomment){
												?>
												<div style="width: 100%; box-sizing: border-box; background-color: white; border-radius: 10px; padding: 14px;">
													<div id="fb-root"></div>
													<script async defer crossorigin="anonymous" src="https://connect.facebook.net/en_US/sdk.js#xfbml=1&amp;version=v5.0&amp;appId=569420283509636&amp;autoLogAppEvents=1"></script>
													 
													<div class="fb-comments" data-href="<?php echo $baseurl ?>?post/<?php echo $row["postid"] ?>" data-width="100%"  data-numposts="14"></div>
													
												</div>
												<?php
											}
											?>
											
										</div>
									</div>								
									
									<script>
									
    									function showimage(img){
                            					$("#imagedisplayer").html("<img src='<?php echo $baseurl ?>" +img+ "' style='height: 100%;'>").fadeIn()
                            				}
                            				
                            		   	function hideimagedisplayer(){
                            					$("#imagedisplayer").fadeOut()
                            				}
                            				
									
										function viewedThis(postid){
											$.post("<?php echo $baseurl ?>viewcounter.php", {
												postid : postid
											}, function(data){
												console.log(data)
											})
										}
										//viewedThis("<?php echo $postid ?>")
										
                                        // JavaScript for automatic slideshow
                                        let slideIndex = 0;
                                        let images = [
                                            "<?php echo $picture ?>", // First image (displayed initially)
                                            <?php
                                            if($row["moreimages"] != ""){
                                                $mimgs = explode(",", $row["moreimages"]);
                                                for($i = 0; $i < count($mimgs); $i++){
                                                    if($mimgs[$i] != ""){
                                                        echo '"' . $baseurl . $mimgs[$i] . '",';
                                                    }
                                                }
                                            }
                                            ?>
                                        ];
                                        
                                        function showSlides() {
                                            slideIndex++;
                                            if (slideIndex >= images.length) {
                                                slideIndex = 0;
                                            }
                                            document.getElementById('display_image').src = images[slideIndex];
                                            setTimeout(showSlides, 5000); // Change image every 2 seconds (2000 milliseconds)
                                        }
                                        
                                        showSlides(); // Start the slideshow


									</script>
									<?php
								}
							}
							?>
							
						</div>
						<div class="randomvids">
							<div class="randomvidblock orderblock">
								<h2><?php echo uilang("Order") ?></h2>
								<label><i class="fa fa-plus"></i> <?php echo uilang("Quantity") ?></label>
								<input id="currentQ" type="number" value=1 onchange="updateCurrentTotal()" min=1 step=1 style="border-radius: 0px;" onkeyup="onlyNumbers(this)">
								
								<?php
								if($row["options"] != ""){
									?>
									<div id="productoptions" style="display: none"><?php echo $row["options"] ?></div>
									<script>
										var moptions = JSON.parse($("#productoptions").html())
										var productoptions = "<label>" + moptions[0].title + "</label>" 
										productoptions += "<select id='productoptionsselect' onchange='overridethisprice()'>"
										for(var i = 0; i < moptions[0].options.length; i++){
											productoptions += "<option value=" +moptions[0].options[i].price+ ">" + moptions[0].options[i].title + "</option>"
										}
										productoptions += "</select>"
										$("#productoptions").html(productoptions).show()
										setTimeout(function(){
											overridethisprice()
										}, 1000)
									</script>
									<?php
								}
								?>
								
								<!--
								<label><i class="fa fa-file-text-o"></i> <?php echo uilang("Notes") ?></label>
								<textarea id="ordernotes" placeholder="<?php echo uilang("Write some notes...") ?>" style="border-radius: 0px;"></textarea>
								-->
								<p id="currenttotal" style="font-size: 30px;">Rp. 12345</p>
								<div class="buybutton" onclick="addthisonetocart()"><i class="fa fa-shopping-cart"></i> <?php echo uilang("Add to Cart") ?></div>
								
								<div id="cartbutton" onclick="showcartui()">
									<div class="cartbuttoncircle" style="-webkit-box-shadow: 0px 0px 15px 0px rgba(0,0,0,0.35); -moz-box-shadow: 0px 0px 15px 0px rgba(0,0,0,0.35); box-shadow: 0px 0px 15px 0px rgba(0,0,0,0.35); border-radius: 50%; background-color: white; text-align: center; display: table-cell; vertical-align: middle; border: 2px solid <?php echo $maincolor ?>; position: relative;">
										<div style="position: absolute; top: 0; text-align: center; font-size: 20px; left: 0; right: 0; padding: 5px; font-weight: bold;" id="cartcount"></div>
										<i class="fa fa-shopping-cart" style="cursor: pointer;"></i>
									</div>
								</div>

								<div id="imagedisplayer" onclick="hideimagedisplayer()"></div>

								<div id="cartui">
									<div style="max-width: 720px; margin: 0 auto;">
									<h3 onclick='hidecartui()' style='color: <?php echo $maincolor ?>; cursor: pointer;'><i class='fa fa-arrow-left'></i> Back</h3>
										<h1><i class='fa fa-shopping-cart'></i> <?php echo uilang("Shopping Cart") ?></h1>
										<div id="cartdata"></div>
									</div>
								</div>
								
								<script>
									var currentprice = <?php echo $saleprice ?>;
									var currentTotal = 0
									var currentitem = {
										id : 0,
										title : "<?php echo $row["title"] ?>",
										price : currentprice,
										quantity : 0,
										image : "<?php echo $picturefile ?>",
										notes : "",
									}
									
									function overridethisprice(){
										currentprice = parseFloat($("#productoptionsselect").val())
										currentitem.price = parseFloat($("#productoptionsselect").val())
										currentitem.title = "<?php echo $row["title"] ?> - " + $("#productoptionsselect option:selected").text()
										updateCurrentTotal()
									}
									
									function updateCurrentTotal(){
										
										var currentQ = $("#currentQ").val()
										if(currentQ > 0){
											currentTotal = currentQ * currentprice
										}else{
											$("#currentQ").val("1")
											currentQ = 1
											currentTotal = currentQ * currentprice
										}
										
										currentitem.quantity = parseFloat(currentQ)
										$("#currenttotal").html("<?php echo $currencysymbol ?> " + tSep(currentTotal.toFixed(<?php echo $deccount ?>)))
									}
									updateCurrentTotal()
									var cartobject = []
											
											function savedata(){
												localStorage.setItem("<?php echo $websitetitle ?>", JSON.stringify(cartobject))
											}
											
											function loaddata(){
												cartobject = JSON.parse(localStorage.getItem("<?php echo $websitetitle ?>"))
											}
											
											if(localStorage.getItem("<?php echo $websitetitle ?>") === null)
												savedata()
											else
												loaddata()
											
											loaddata()
											updatecartcount()
									
									function addthisonetocart(){
										
										

										currentitem.notes = $("#ordernotes").val()
										
										if(cartobject.length == 0){
											console.log("Added first product")
											cartobject.push(currentitem)
											updatecartcount()
											savedata()
											location.reload()
											return
										}else{
											for(var i = 0; i < cartobject.length; i++){
												if(cartobject[i].title == currentitem.title && cartobject[i].price == currentitem.price){
													console.log("Added quantity only")
													cartobject[i].quantity += currentitem.quantity
													updatecartcount()
													savedata()
													location.reload()
													return
												}
											}
											console.log("Pushing new product to cartobject")
											cartobject.push(currentitem)
											updatecartcount()
											savedata()
											location.reload()
											return
										}	

									}

									function updatecartcount(){
					
									$("#cartbutton").fadeOut(100, function(){
										$("#cartbutton").fadeIn()
									})
									$("#cartcount").html(cartobject.length)
									
									}

									function removeitem(i){
										cartobject.splice(i, 1);
										showcartui();
									}

									var ordermessage = ""
				
								function showcartui(){
									
									var today = new Date()
									var date = today.getFullYear()+'-'+(today.getMonth()+1)+'-'+today.getDate()
									var time = today.getHours() + ":" + today.getMinutes() + ":" + today.getSeconds()
									var dateTime = date+' '+time
									var orderid = ( Math.floor(Math.random() * 9000) + 1000 ) + "/" + dateTime
									
									ordermessage = "ORDER ID: " + orderid + "\nDATE: " +today+ "\n"
									var cartdata = ""
									var grandtotal = 0;
									if(cartobject.length > 0){
										cartdata += "<div style='display: table; width: 100%;'>";
										for(var i = 0; i < cartobject.length; i++){
											var tmpttl = cartobject[i].price * cartobject[i].quantity
											cartdata += "<div style='margin-bottom: 10px;'><div style='display: table-cell; vertical-align: middle;'><img src='<?php echo $baseurl ?>"+cartobject[i].image+"' style='max-width: 64px; border-radius: 5px; margin-bottom: 10px;'></div><div style='display: table-cell; vertical-align: middle; padding-left: 10px; padding-right: 10px; font-size: 14px;'>"+cartobject[i].title + " <?php echo $currencysymbol ?>" + tSep(parseFloat(cartobject[i].price).toFixed(<?php echo $deccount ?>)) + "</div><div style='display: table-cell; vertical-align: middle;'>*</div><div style='display: table-cell; vertical-align: top;'><input id='cartq"+i+"' onchange='modifycq("+i+")' class='productquantity' type='number' value=" + cartobject[i].quantity + " min=1 style='vertical-align: middle; display: inline-block; width: 60px; font-weight: bold; padding: 10px; margin: 5px; border-radius: 0px;' onkeyup='onlyNumbers(this)'></div><div style='display: table-cell; vertical-align: middle;'>=</div><div style='display: table-cell; vertical-align: middle;'><div style='padding-left: 5px; padding-right: 5px;'><?php echo $currencysymbol ?>" + tSep(tmpttl.toFixed(<?php echo $deccount ?>)) + "</div></div><div style='display: table-cell; vertical-align: middle; padding-left: 5px; padding-right: 5px;' onclick='removeitem("+i+")'><i class='fa fa-trash' style='color: red;'></i></div></div>"
											grandtotal += tmpttl
											
											ordermessage += "- " + cartobject[i].title + " x " + cartobject[i].quantity + " = <?php echo $currencysymbol ?> " + tmpttl.toFixed(<?php echo $deccount ?>) + "\n"
										}
										cartdata += "</div>";
									}
									
									ordermessage += "<?php echo uilang("Total") ?> = <?php echo $currencysymbol ?> " + grandtotal.toFixed(<?php echo $deccount ?>) + "\n"
									
									cartdata += "<hr style='background-color: white;'><h1><?php echo uilang("Total") ?> = <?php echo $currencysymbol ?>" + tSep(grandtotal.toFixed(<?php echo $deccount ?>)) + "</h1>"
									cartdata += "<h3><?php echo uilang("Contact Information") ?></h3><label><?php echo uilang("Name") ?></label><input id='cdname' placeholder='<?php echo uilang("Name") ?>'>"
									cartdata += "<label><?php echo uilang("Mobile") ?></label><input id='cdmobile' type='number' placeholder='<?php echo uilang("Mobile") ?>'>"
									cartdata += "<label><?php echo uilang("Delivery Address") ?></label><input id='cdaddress' placeholder='<?php echo uilang("Delivery Address") ?>'>"
									cartdata += "<label><?php echo uilang("Delivery Method") ?></label><select id='cdmethod'><?php echo uilang("Delivery Method") ?><option>Take Away</option><option>Home Delivery</option><option>Dining</option></select>"
									cartdata += "<label><?php echo uilang("Order Notes") ?></label><textarea id='cartordernotes' placeholder='<?php echo uilang("Order Notes") ?>'></textarea>"
									cartdata += "<div style='text-align: center;'><div class='buybutton' onclick='hidecartui()'><i class='fa fa-arrow-left'></i> <?php echo uilang("Back to Shop") ?></div><div class='buybutton' onclick='clearcart()'><i class='fa fa-times'></i> <?php echo uilang("Clear Cart") ?></div><div class='buybutton' onclick='chatnow()'><i class='fa fa-whatsapp'></i> <?php echo uilang("Order on WhatsApp") ?></div></div>"
									$("#cartdata").html(cartdata)
									$("#cartui").fadeIn()
									savedata()
									
								}

								function hidecartui(){
					
									$("#cartui").fadeOut()
									
								}
								
								function clearcart(){
									cartobject = []
									showcartui()
									updatecartcount()
								}

								function modifycq(n){
									var newvalue = parseFloat($("#cartq"+n).val())
									cartobject[n].quantity = newvalue
									showcartui()
								}

								function chatnow(){
									var cdname = $("#cdname").val()
									var cdmobile = $("#cdmobile").val()
									var cdaddress = $("#cdaddress").val()
									var cdmethod = $("#cdmethod").val()
									
									if(cdname != "" && cdmobile != "" && cdaddress != "" && cdmethod != ""){
									
										ordermessage += "<?php echo uilang("Name") ?>: " + cdname + "\n<?php echo uilang("Mobile") ?>: " + cdmobile + "\n<?php echo uilang("Address") ?>: " + cdaddress + "\n<?php echo uilang("Delivery Method") ?>: " + cdmethod + "\n" + "ORDER NOTES: " + $("#cartordernotes").val() + "\n" + "<?php echo $baseurl ?>?post=<?php echo $row["postid"] ?>"
										$.post("<?php echo $baseurl ?>ordernotes.php", {
											"message" : ordermessage
										}, function(data){
											ordermessage = ordermessage.replaceAll("&", "and");
											var omuri = encodeURI(ordermessage);
											console.log(ordermessage);
											//location.href = "https://wa.me/<?php echo $adminwhatsapp ?>?text=" + omuri
											window.open("https://wa.me/<?php echo $adminwhatsapp ?>?text=" + omuri, '_blank');
										})
									
									}else{
										alert("<?php echo uilang("Please fill all details.") ?>")
									}
								}

													
								</script>
								
							</div>
							
							<div class="randomvidblock"><?php echo uilang("You may like:") ?></div>
							<?php
							$sql = "SELECT * FROM $tableposts ORDER BY RAND() LIMIT 5";
							$result = mysqli_query($connection, $sql);
							if(mysqli_num_rows($result) > 0){
								while($row = mysqli_fetch_assoc($result)){
									?>
									<a href="<?php echo $baseurl ?>?post=<?php echo $row["postid"] ?>">
										<div class="randomvidblock">
											<?php
											$imagefile = $row["picture"];
											if($imagefile == ""){
												$imagefile = "images/defaultimg.jpg";
											}else{
												$imagefile = "pictures/" . $imagefile;
											}										

											$saleprice = number_format($row["normalprice"], $deccount);
											$oldprice = "";
											if($row["discountprice"] != 0){
												$saleprice = number_format($row["discountprice"], $deccount);
												$oldprice = "<span style='margin: 0px; margin-top: 20px; text-decoration: line-through; font-size: 12px; margin-right: 10px; color: gray;'>" . $currencysymbol . number_format($row["normalprice"], $deccount) . "</span>";
											}
											
											?>
											<div class="lilimage" style="background: url(<?php echo $baseurl . $imagefile ?>) no-repeat center center; background-size: cover; -webkit-background-size: cover; -moz-background-size: cover; -o-background-size: cover;"></div>
											<div class="lildescr">
												<div class="shorttext" style="font-size: 18px; font-weight: bold;">
													<?php echo $row["title"] ?><br><i class="fa fa-angle-double-right"></i> <?php echo $oldprice. $currencysymbol . $saleprice ?>
												</div>
												<div style="padding-left: 14px;">
													<p><?php echo shorten_text(strip_tags($row["content"]), 75, ' ...', false) ?></p>
												</div>
												<div style="padding-left: 14px;">
													<p style="color: <?php echo $maincolor ?>; font-weight: bold; font-size: 12px;"><?php if($enablepublishdate){ ?><i class="fa fa-calendar" style="width: 10px;"></i> <?php echo $postdate ?> <?php } ?><i class="fa fa-tag" style="margin-left: 5px; width: 10px;"></i> <?php echo showCatName($row["catid"]) ?></p>
												</div>
												
											</div>
										</div>
									</a>
									<?php
								}
							}
							?>
						</div>
					</div>
				</div>
				<?php
			}
			
		//prHome
			
			else{
				?>
				<main>
				<?php
				if($enablerecentpostsliders){
					$newest = array();
					$result = mysqli_query($connection, "SELECT * FROM $tableposts ORDER BY id DESC LIMIT 5");
					if($result)
						$newest = mysqli_fetch_all($result, MYSQLI_ASSOC);
					$slides = array_slice($newest, 0, 3);
					$sidetiles = array_slice($newest, 3);
					
					if(count($slides) > 0){
						?>
						<section class="hero<?php if(count($sidetiles) == 0) echo " hero-wide" ?>" aria-label="<?php echo uilang("New products") ?>">
							<div class="tile heroslider">
								<div class="ring" aria-hidden="true">
									<svg viewBox="0 0 200 200"><circle class="ringglow" cx="100" cy="100" r="99" pathLength="100"/><circle class="ringline" cx="100" cy="100" r="99" pathLength="100"/></svg>
								</div>
								<div id="firstthree">
									<?php
									foreach($slides as $row){
										?>
										<div>
											<article class="slide">
												<div class="slidetext">
													<span class="tag"><?php echo esc(showCatName($row["catid"])) ?></span>
													<h2><?php echo esc($row["title"]) ?></h2>
													<p><?php echo esc(summary($row["content"], 110)) ?></p>
													<div class="slideprice"><?php echo pricehtml($row) ?></div>
													<a class="cta" href="<?php echo $baseurl ?>?post=<?php echo urlencode($row["postid"]) ?>"><?php echo uilang("View product") ?><span><?php echo $arrowicon ?></span></a>
												</div>
												<div class="slidephoto"><img src="<?php echo $baseurl . esc(productimage($row)) ?>" alt=""></div>
											</article>
										</div>
										<?php
									}
									?>
								</div>
								<?php if(count($slides) > 1){ ?>
								<div class="stops" data-count="<?php echo count($slides) ?>">
									<?php foreach($slides as $n => $row){ ?>
									<button type="button" class="stop" aria-label="<?php echo esc($row["title"]) ?>" aria-current="<?php echo $n == 0 ? "true" : "false" ?>" onclick="$('#firstthree').slick('slickGoTo', <?php echo $n ?>)"></button>
									<?php } ?>
									<span class="knob" aria-hidden="true">01</span>
								</div>
								<?php } ?>
							</div>
							<?php if(count($sidetiles) > 0){ ?>
							<div class="sidetiles">
								<?php foreach($sidetiles as $row){ ?>
								<a class="tile sidetile" href="<?php echo $baseurl ?>?post=<?php echo urlencode($row["postid"]) ?>">
									<img src="<?php echo $baseurl . esc(productimage($row)) ?>" alt="">
									<span class="roundarrow"><?php echo $arrowicon ?></span>
									<div class="sidetext">
										<h2><?php echo esc($row["title"]) ?></h2>
										<div><?php echo pricehtml($row) ?></div>
									</div>
								</a>
								<?php } ?>
							</div>
							<?php } ?>
						</section>
						<?php
					}
				}
				?>
				
				<nav class="categories" id="categoriesbar" aria-label="<?php echo uilang("Categories") ?>">
					<button type="button" class="pill active" aria-pressed="true" data-category="" onclick="filtercategory('')"><?php echo uilang("All") ?></button>
					<?php
					$result = mysqli_query($connection, "SELECT * FROM $tablecategories ORDER BY category ASC");
					if($result){
						while($row = mysqli_fetch_assoc($result)){
							?>
							<button type="button" class="pill" aria-pressed="false" data-category="<?php echo esc($row["category"]) ?>" onclick="filtercategory(this.getAttribute('data-category'))"><?php echo esc($row["category"]) ?></button>
							<?php
						}
					}
					?>
				</nav>
				
				<section class="products" aria-label="<?php echo uilang("Products") ?>">
					<?php
					$productindex = 0;
					$sincewide = 1;
					$result = mysqli_query($connection, "SELECT * FROM $tableposts ORDER BY id DESC");
					while($result && $row = mysqli_fetch_assoc($result)){
						$posturl = $baseurl . "?post=" . urlencode($row["postid"]);
						$onsale = $row["discountprice"] != 0;
						$saleprice = $onsale ? $row["discountprice"] : $row["normalprice"];
						
						//Discounted products get a double-width card, at most one in every five and never first, where it would repeat the hero
						$wide = $onsale && $sincewide >= 4;
						$sincewide = $wide ? 0 : $sincewide + 1;
						?>
						<article class="filmblock<?php if($wide) echo " wide" ?>">
							<div class="categoryname" style="display: none;"><?php echo esc(showCatName($row["catid"])) ?></div>
							<div class="realproducttitle" style="display: none;"><?php echo esc($row["title"]) ?></div>
							<div class="searchtext" style="display: none;"><?php echo esc(strip_tags($row["content"])) ?></div>
							<div class="prodimage" style="display: none;"><?php echo esc(productimage($row)) ?></div>
							<span style="display: none;" class="thiscurrentprice"><?php echo $saleprice ?></span>
							
							<a class="cardphoto" href="<?php echo $posturl ?>" tabindex="-1" aria-hidden="true">
								<img class="<?php echo $thumbnailmode == "1" ? "stretched" : "" ?>" src="<?php echo $baseurl . esc(productimage($row)) ?>" alt="" loading="lazy">
								<?php if($onsale){ ?><span class="sale"><?php echo uilang("Sale") ?></span><?php } ?>
							</a>
							<div class="cardtext">
								<h2 class="producttitle"><a href="<?php echo $posturl ?>"><?php echo esc($row["title"]) ?></a></h2>
								<?php if($wide){ ?><p class="cardsummary"><?php echo esc(summary($row["content"], 160)) ?></p><?php } ?>
								<div class="cardprice">
									<span class="price thiscurrentpricedisplay"><?php echo $currencysymbol . number_format($saleprice, $deccount) ?></span>
									<?php if($onsale){ ?><del class="oldprice"><?php echo $currencysymbol . number_format($row["normalprice"], $deccount) ?></del><?php } ?>
								</div>
								<div class="productoptions" style="display: none;"><?php echo $row["options"] ?></div>
								<button type="button" class="addbutton" onclick="addfromcard(<?php echo $productindex ?>)"><?php echo uilang("Add to Cart") ?></button>
								<div class="stepper" role="group" aria-label="<?php echo uilang("Quantity") ?>" style="display: none;">
									<button type="button" class="stepdown" aria-label="<?php echo uilang("Remove one") ?>" onclick="stepcard(<?php echo $productindex ?>, -1)"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 12h12"/></svg></button>
									<span class="stepcount" aria-live="polite">1</span>
									<button type="button" class="stepup" aria-label="<?php echo uilang("Add one") ?>" onclick="stepcard(<?php echo $productindex ?>, 1)"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 12h12M12 6v12"/></svg></button>
								</div>
							</div>
						</article>
						<?php
						$productindex = $productindex + 1;
					}
					?>
					<p id="noproducts" role="status"<?php if($productindex > 0) echo ' style="display: none;"' ?>><?php echo $productindex > 0 ? uilang("Nothing found") : uilang("There is no post published") ?></p>
				</section>
				</main>
				<?php
			}
			
			if(!$ishome){
			?>
			
			<div id="cartbutton" onclick="showcartui()">
				<div class="cartbuttoncircle" style="-webkit-box-shadow: 0px 0px 15px 0px rgba(0,0,0,0.35); -moz-box-shadow: 0px 0px 15px 0px rgba(0,0,0,0.35); box-shadow: 0px 0px 15px 0px rgba(0,0,0,0.35); border-radius: 50%; background-color: white; text-align: center; display: table-cell; vertical-align: middle; border: 2px solid <?php echo $maincolor ?>; position: relative;">
					<div style="position: absolute; top: 0; text-align: center; font-size: 20px; left: 0; right: 0; padding: 5px; font-weight: bold;" id="cartcount"></div>
					<i class="fa fa-shopping-cart" style="cursor: pointer;"></i>
				</div>
			</div>
			<?php } ?>
			
			<div id="imagedisplayer" onclick="hideimagedisplayer()"></div>
			
			
			<!-- Footer -->
			<?php if($ishome){ ?>
			<footer class="tile sitefooter">
				<div>
					<strong><?php echo esc($websitetitle) ?></strong>
					<div class="about"><?php echo $about ?></div>
				</div>
				<span>© <?php echo date("Y"); ?> <?php echo esc($websitetitle) ?>. All rights reserved.</span>
			</footer>
			<?php } else { ?>
			<div class="section footercopyright">
				<span>© <?php echo date("Y"); ?> <?php echo $websitetitle; ?>. All rights reserved.</span>
			</div>
			<?php } ?>
			
			<div id="cartui">
				<div style="max-width: 720px; margin: 0 auto;">
				<h3 onclick='hidecartui()' style='color: <?php echo $ishome ? "inherit" : $maincolor ?>; cursor: pointer;'><i class='fa fa-arrow-left'></i> Back</h3>
					<h1><i class='fa fa-shopping-cart'></i> <?php echo uilang("Shopping Cart") ?></h1>
					<div id="cartdata"></div>
				</div>
			</div>
			
			
			
			<script>
			
				function showimage(img){
					$("#imagedisplayer").html("<img src='<?php echo $baseurl ?>" +img+ "' style='height: 100%;'>").fadeIn()
				}
				
				function hideimagedisplayer(){
					$("#imagedisplayer").fadeOut()
				}
				
				var currentcategory = ""
				
				function filtercategory(catname){
					currentcategory = catname
					$(".pill").each(function(){
						var active = $(this).attr("data-category") == catname
						$(this).toggleClass("active", active).attr("aria-pressed", active)
					})
					applyfilters()
				}
				
				//Show the products that match both the category and the search text
				function applyfilters(){
					var keyword = ($("#quicksearch").val() || "").trim().toLowerCase()
					var shown = 0
					$(".filmblock").each(function(){
						var card = $(this)
						var category = card.find(".categoryname").text()
						var text = (category + " " + card.find(".realproducttitle").text() + " " + card.find(".searchtext").text()).toLowerCase()
						var match = (currentcategory == "" || category == currentcategory) && text.indexOf(keyword) > -1
						card.toggle(match)
						if(match) shown++
					})
					if($(".filmblock").length > 0)
						$("#noproducts").toggle(shown == 0)
				}
				
				function showproductoptions(){
					for(var i = 0; i < $(".filmblock").length; i++){
						var po = $(".filmblock").eq(i).find(".productoptions").html()
						if(po != ""){
							//Skip products whose saved options are broken, so the cart keeps working
							try{
								var poobject = JSON.parse(po)
							}catch(e){
								$(".filmblock").eq(i).find(".productoptions").empty()
								continue
							}
							var pocontents = ""
							for(var x = 0; x < poobject[0].options.length; x++){
								if(x == 0){
									var selectedprice = poobject[0].options[x].price
									$(".thiscurrentprice").eq(i).html(selectedprice)
									selectedprice = parseFloat(selectedprice)
									$(".thiscurrentpricedisplay").eq(i).html("<?php echo $currencysymbol ?>" + tSep(selectedprice.toFixed(<?php echo $deccount ?>)))
								}
								pocontents += "<option value=" +poobject[0].options[x].price + ">" +poobject[0].options[x].title+ "</option>"
							}
							$(".filmblock").eq(i).find(".productoptions").html("<label class='poptionname'>" +poobject[0].title+ "</label><select onchange='overrideprice("+i+")' class='currentproductoption"+i+"'>" + pocontents + "</select>").show()
						}
					}
				}
				
				showproductoptions()
				
				function overrideprice(n){
					var selectedprice = $(".currentproductoption"+n+" option:selected").val()
					$(".thiscurrentprice").eq(n).html($(".currentproductoption"+n+" option:selected").val())
					selectedprice = parseFloat(selectedprice)
					$(".thiscurrentpricedisplay").eq(n).html("<?php echo $currencysymbol ?>" + tSep(selectedprice.toFixed(<?php echo $deccount ?>)))
					synccards()
				}
				
				var cartobject = []
				
				function savedata(){
					localStorage.setItem("<?php echo $websitetitle ?>", JSON.stringify(cartobject))
				}
				
				function loaddata(){
					cartobject = JSON.parse(localStorage.getItem("<?php echo $websitetitle ?>"))
				}
				
				if(localStorage.getItem("<?php echo $websitetitle ?>") === null)
					savedata()
				else
					loaddata()
				
				loaddata()
				updatecartcount()
				
				//Name (with the chosen option) and price a card would add to the cart
				function cardproduct(n){
					var card = $(".filmblock").eq(n)
					var option = card.find(".currentproductoption"+n+" option:selected").text()
					return {
						title : card.find(".realproducttitle").text() + (option != "" ? " - " + option : ""),
						price : parseFloat(card.find(".thiscurrentprice").text())
					}
				}
				
				//Position of a card's product in the cart, or -1
				function cardincart(n){
					var product = cardproduct(n)
					for(var i = 0; i < cartobject.length; i++){
						if(cartobject[i].title == product.title && cartobject[i].price == product.price)
							return i
					}
					return -1
				}
				
				//Cards already in the cart show - 1 + instead of the add button
				function synccards(){
					$(".filmblock").each(function(n){
						var i = cardincart(n)
						$(this).find(".addbutton").toggle(i < 0)
						$(this).find(".stepper").css("display", i < 0 ? "none" : "flex")
						if(i >= 0)
							$(this).find(".stepcount").text(cartobject[i].quantity)
					})
				}
				
				function addfromcard(n){
					addtocart(n)
					var card = $(".filmblock").eq(n)
					card.find(".stepup").trigger("focus")
					flytocart(card.find(".cardphoto img")[0])
				}
				
				function stepcard(n, change){
					var i = cardincart(n)
					if(i < 0)
						return
					cartobject[i].quantity += change
					if(cartobject[i].quantity < 1)
						cartobject.splice(i, 1)
					savedata()
					updatecartcount()
					if(cardincart(n) < 0)
						$(".filmblock").eq(n).find(".addbutton").trigger("focus")
				}
				
				//The product photo travels to the cart button
				function flytocart(photo){
					var cart = document.getElementById("cartbutton")
					if(!photo || !photo.animate || window.matchMedia("(prefers-reduced-motion: reduce)").matches)
						return
					var from = photo.getBoundingClientRect(), to = cart.getBoundingClientRect()
					var copy = photo.cloneNode()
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
				
				function addtocart(n){
					
					var prod = $(".filmblock").eq(n)
					var prodtitle = cardproduct(n).title
					var prodprice = cardproduct(n).price
					var prodquantity = 1
					var prodimage = prod.find(".prodimage").eq(0).text()
					
					function pushit(){
						cartobject.push({
							id : n,
							title : prodtitle,
							price : prodprice,
							quantity : prodquantity,
							image : prodimage,
							notes : "",
						})
						updatecartcount()
						savedata()
					}
					
					if(cartobject.length == 0){
						pushit()
					}else{
						for(var i = 0; i < cartobject.length; i++){
							if(cartobject[i].title == prodtitle && cartobject[i].price == prodprice){
								cartobject[i].quantity += prodquantity
								updatecartcount()
								savedata()
								return
							}
						}
						pushit()
						return
					}				
					
				}
				
				function updatecartcount(){
					
					<?php if(!$ishome){ ?>
					$("#cartbutton").fadeOut(100, function(){
						$("#cartbutton").fadeIn()
					})
					<?php } ?>
					$("#cartcount").html(cartobject.length)
					synccards()
					
				}
				
				function removeitem(i){
					cartobject.splice(i, 1);
					showcartui();
					updatecartcount();
				}
				
				var ordermessage = ""
				
				function showcartui(){
					
					var today = new Date()
					var date = today.getFullYear()+'-'+(today.getMonth()+1)+'-'+today.getDate()
					var time = today.getHours() + ":" + today.getMinutes() + ":" + today.getSeconds()
					var dateTime = date+' '+time
					var orderid = ( Math.floor(Math.random() * 9000) + 1000 ) + "/" + dateTime
					
					ordermessage = "ORDER ID: " + orderid + "\nDATE: " +today+ "\n"
					var cartdata = ""
					var grandtotal = 0;
					if(cartobject.length > 0){
						cartdata += "<div style='display: table; width: 100%;'>";
						for(var i = 0; i < cartobject.length; i++){
							var tmpttl = cartobject[i].price * cartobject[i].quantity
							cartdata += "<div style='margin-bottom: 10px;'><div style='display: table-cell; vertical-align: middle;'><img src='<?php echo $baseurl ?>"+cartobject[i].image+"' style='max-width: 64px; border-radius: 5px; margin-bottom: 10px;'></div><div style='display: table-cell; vertical-align: middle; padding-left: 10px; padding-right: 10px; font-size: 14px;'>"+cartobject[i].title + " <?php echo $currencysymbol ?>" + tSep(parseFloat(cartobject[i].price).toFixed(<?php echo $deccount ?>)) + "</div><div style='display: table-cell; vertical-align: middle;'>*</div><div style='display: table-cell; vertical-align: top;'><input id='cartq"+i+"' onchange='modifycq("+i+")' class='productquantity' type='number' value=" + cartobject[i].quantity + " min=1 style='vertical-align: middle; display: inline-block; width: 60px; font-weight: bold; padding: 10px; margin: 5px; border-radius: 0px;' onkeyup='onlyNumbers(this)'></div><div style='display: table-cell; vertical-align: middle;'>=</div><div style='display: table-cell; vertical-align: middle;'><div style='padding-left: 5px; padding-right: 5px;'><?php echo $currencysymbol ?>" + tSep(tmpttl.toFixed(<?php echo $deccount ?>)) + "</div></div><div style='display: table-cell; vertical-align: middle; padding-left: 5px; padding-right: 5px;' onclick='removeitem("+i+")'><i class='fa fa-trash' style='color: red;'></i></div></div>"
							grandtotal += tmpttl
							
							ordermessage += "- " + cartobject[i].title + " x " + cartobject[i].quantity + " = <?php echo $currencysymbol ?> " + tmpttl.toFixed(<?php echo $deccount ?>) + "\n"
						}
						cartdata += "</div>";
					}
					
					ordermessage += "<?php echo uilang("Total") ?> = <?php echo $currencysymbol ?> " + grandtotal.toFixed(<?php echo $deccount ?>) + "\n"
					
					cartdata += "<hr style='background-color: white;'><h1><?php echo uilang("Total") ?> = <?php echo $currencysymbol ?>" + tSep(grandtotal.toFixed(<?php echo $deccount ?>)) + "</h1>"
					cartdata += "<h3><?php echo uilang("Contact Information") ?></h3><label><?php echo uilang("Name") ?></label><input id='cdname' placeholder='<?php echo uilang("Name") ?>'>"
					cartdata += "<label><?php echo uilang("Mobile") ?></label><input id='cdmobile' type='number' placeholder='<?php echo uilang("Mobile") ?>'>"
					cartdata += "<label><?php echo uilang("Delivery Address") ?></label><input id='cdaddress' placeholder='<?php echo uilang("Delivery Address") ?>'>"
					cartdata += "<label><?php echo uilang("Delivery Method") ?></label><select id='cdmethod'><?php echo uilang("Delivery Method") ?><option>Take Away</option><option>Home Delivery</option><option>Dining</option></select>"
					cartdata += "<label><?php echo uilang("Order Notes") ?></label><textarea id='cartordernotes' placeholder='<?php echo uilang("Order Notes") ?>'></textarea>"
					cartdata += "<div style='text-align: center;'><div class='buybutton' onclick='hidecartui()'><i class='fa fa-arrow-left'></i> <?php echo uilang("Back to Shop") ?></div><div class='buybutton' onclick='clearcart()'><i class='fa fa-times'></i> <?php echo uilang("Clear Cart") ?></div><div class='buybutton' onclick='chatnow()'><i class='fa fa-whatsapp'></i> <?php echo uilang("Order on WhatsApp") ?></div></div>"
					$("#cartdata").html(cartdata)
					$("#cartui").fadeIn()
					savedata()
					
				}
				
				function hidecartui(){
					
					$("#cartui").fadeOut()
					
				}
				
				function clearcart(){
					cartobject = []
					showcartui()
					updatecartcount()
				}
				
				function modifycq(n){
					var newvalue = parseFloat($("#cartq"+n).val())
					cartobject[n].quantity = newvalue
					showcartui()
					synccards()
				}
				
				function chatnow(){
					var cdname = $("#cdname").val()
					var cdmobile = $("#cdmobile").val()
					var cdaddress = $("#cdaddress").val()
					var cdmethod = $("#cdmethod").val()
					
					if(cdname != "" && cdmobile != "" && cdaddress != "" && cdmethod != ""){
					
						ordermessage += "<?php echo uilang("Name") ?>: " + cdname + "\n<?php echo uilang("Mobile") ?>: " + cdmobile + "\n<?php echo uilang("Address") ?>: " + cdaddress + "\n<?php echo uilang("Delivery Method") ?>: " + cdmethod + "\n" + "ORDER NOTES: " + $("#cartordernotes").val()
						$.post("<?php echo $baseurl ?>ordernotes.php", {
							"message" : ordermessage
						}, function(data){
							ordermessage = ordermessage.replaceAll("&", "and");
							var omuri = encodeURI(ordermessage);
							console.log(ordermessage);
							//location.href = "https://wa.me/<?php echo $adminwhatsapp ?>?text=" + omuri
							window.open("https://wa.me/<?php echo $adminwhatsapp ?>?text=" + omuri, '_blank');
						})
					
					}else{
						alert("<?php echo uilang("Please fill all details.") ?>")
					}
				}
				
				function quicksearch(){
					$(".searchbox").toggleClass("hastext", $("#quicksearch").val() != "")
					applyfilters()
				}
				
				function clearSearchInput(){
					$("#quicksearch").val("").trigger("focus")
					quicksearch()
				}
				
				var postsearchinterval
				function searchonhomepage(){
					clearInterval(postsearchinterval)
					postsearchinterval = setTimeout(function(){
						var qstring = $("#quicksearch").val()
						if(qstring != "")
							location.href = "<?php echo $baseurl ?>#search=" + qstring
					}, 2000)
				}
				
				try{
					if(location.href.split("#")[1].split("=")[0] == "search"){
						if(location.href.split("#")[1].split("=")[1] != ""){
							$("#quicksearch").val(decodeURIComponent(location.href.split("#")[1].split("=")[1]))
							quicksearch()
						}
					}else if(location.href.split("#")[1].split("=")[0] == "filtercat"){
						if(location.href.split("#")[1].split("=")[1] != ""){
							var linkedcategory = decodeURIComponent(location.href.split("#")[1].split("=")[1])
								filtercategory(linkedcategory == "all" ? "" : linkedcategory);
						}
					}
				}catch(e){
					console.log(e)
				}
				
				$(document).ready(function(){
					//The knob slides along the ring to the photo that is showing
					$('#firstthree').on("beforeChange", function(event, slick, from, to){
						$(".stops").attr("data-at", to).find(".stop").each(function(n){
							$(this).attr("aria-current", n == to)
						})
						$(".knob").text("0" + (to + 1))
					})
					$('#firstthree').slick({
						autoplaySpeed: 6000,
						autoplay : !window.matchMedia("(prefers-reduced-motion: reduce)").matches,
						infinite: true,
						fade: true,
						arrows: false,
					});
					$(".stops").on("mouseenter focusin", function(){
						$('#firstthree').slick("slickPause")
					})
				})
				
				function onlyNumbers(num){
				   if ( /[^0-9]+/.test(num.value) ){
					  num.value = num.value.replace(/[^0-9]*/g,"")
				   }
				}
			</script>
		</body>
	</html>
	
	<?php

}
?>

