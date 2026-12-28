const checkout = document.currentScript.dataset;
if (checkout.mode === 'sandbox') Paddle.Environment.set('sandbox');
Paddle.Initialize({token: checkout.token});
Paddle.Checkout.open({
  transactionId: checkout.transaction,
  settings: {successUrl: checkout.return, allowLogout: false}
});
