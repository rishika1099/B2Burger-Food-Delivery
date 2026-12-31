if (document.readyState == 'loading') {
    document.addEventListener('DOMContentLoaded', ready)
} else {
    ready()
}

function ready() {
    var removeCartItemButtons = document.getElementsByClassName('btn-danger')
    for (var i = 0; i < removeCartItemButtons.length; i++) {
        var button = removeCartItemButtons[i]
        button.addEventListener('click', removeCartItem)
    }

    var quantityInputs = document.getElementsByClassName('cart-quantity-input')
    for (var i = 0; i < quantityInputs.length; i++) {
        var input = quantityInputs[i]
        input.addEventListener('change', quantityChanged)
    }

    var addToCartButtons = document.getElementsByClassName('shop-item-button')
    for (var i = 0; i < addToCartButtons.length; i++) {
        var button = addToCartButtons[i]
        button.addEventListener('click', addToCartClicked)
    }

    document.getElementById('purchase-form').addEventListener('submit', purchaseClicked)
    restoreCart()
}

function cartContents() {
    var items = {}
    var cartRows = document.querySelectorAll('.cart-items .cart-row')
    for (var i = 0; i < cartRows.length; i++) {
        items[cartRows[i].dataset.id] = parseInt(cartRows[i].getElementsByClassName('cart-quantity-input')[0].value)
    }
    return items
}

// Keeps the cart for a week in a cookie, so a reload does not empty it.
function saveCart() {
    document.cookie = 'cart=' + encodeURIComponent(JSON.stringify(cartContents())) +
        '; path=/; max-age=604800; SameSite=Lax' + (location.protocol == 'https:' ? '; Secure' : '')
}

// Sends item ids and quantities to the server, which looks up the prices itself.
function purchaseClicked(event) {
    var items = cartContents()
    if (Object.keys(items).length == 0) {
        event.preventDefault()
        alert('Your cart is empty')
        return
    }
    event.target.elements['items'].value = JSON.stringify(items)
}

// Puts back the saved cart, for example after a reload or "Change cart" at checkout.
function restoreCart() {
    var saved = JSON.parse(document.getElementById('cart').dataset.saved)
    for (var id in saved) {
        var shopItem = document.querySelector('.shop-item[data-id="' + id + '"]')
        if (shopItem) {
            addShopItem(shopItem, saved[id])
        }
    }
    updateCartTotal()
}

function removeCartItem(event) {
    var buttonClicked = event.target
    buttonClicked.parentElement.parentElement.remove()
    updateCartTotal()
}

function quantityChanged(event) {
    var input = event.target
    var quantity = parseInt(input.value)
    input.value = isNaN(quantity) || quantity < 1 ? 1 : Math.min(quantity, 20)
    updateCartTotal()
}

function addToCartClicked(event) {
    addShopItem(event.target.parentElement.parentElement, 1)
    updateCartTotal()
}

function addShopItem(shopItem, quantity) {
    var title = shopItem.getElementsByClassName('shop-item-title1')[0].innerText
    var price = shopItem.getElementsByClassName('shop-item-price1')[0].innerText
    var imageSrc = shopItem.getElementsByClassName('shop-item-image1')[0].src
    addItemToCart(shopItem.dataset.id, title, price, imageSrc, quantity)
}

function addItemToCart(id, title, price, imageSrc, quantity) {
    var cartRow = document.createElement('div')
    cartRow.dataset.id = id
    cartRow.classList.add('cart-row')
    var cartItems = document.getElementsByClassName('cart-items')[0]
    var cartItemNames = cartItems.getElementsByClassName('cart-item-title')
    for (var i = 0; i < cartItemNames.length; i++) {
        if (cartItemNames[i].innerText == title) {
            alert('This item is already added to the cart')
            return
        }
    }
    var cartRowContents = `
        <div class="cart-item cart-column">
            <img class="cart-item-image" src="${imageSrc}" width="100" height="100">
            <span class="cart-item-title"></span>
        </div>
        <span class="cart-price cart-column">${price}</span>
        <div class="cart-quantity cart-column">
            <input class="cart-quantity-input" type="number" min="1" max="20">
            <button class="btn btn-danger" type="button">REMOVE</button>
        </div>`
    cartRow.innerHTML = cartRowContents
    cartRow.getElementsByClassName('cart-item-title')[0].innerText = title
    cartRow.getElementsByClassName('cart-quantity-input')[0].value = quantity
    cartItems.append(cartRow)
    cartRow.getElementsByClassName('btn-danger')[0].addEventListener('click', removeCartItem)
    cartRow.getElementsByClassName('cart-quantity-input')[0].addEventListener('change', quantityChanged)
}

function updateCartTotal() {
    var cartItemContainer = document.getElementsByClassName('cart-items')[0]
    var cartRows = cartItemContainer.getElementsByClassName('cart-row')
    var total = 0
    for (var i = 0; i < cartRows.length; i++) {
        var cartRow = cartRows[i]
        var priceElement = cartRow.getElementsByClassName('cart-price')[0]
        var quantityElement = cartRow.getElementsByClassName('cart-quantity-input')[0]
        var price = parseFloat(priceElement.innerText.replace('$', ''))
        var quantity = quantityElement.value
        total = total + (price * quantity)
    }
    total = Math.round(total * 100) / 100
    document.getElementsByClassName('cart-total-price')[0].innerText = '$' + total
    saveCart()
}
