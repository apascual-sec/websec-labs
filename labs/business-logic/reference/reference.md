---
title: Business logic and race conditions — Reference
brand: Business <span>logic</span>
tagline: Logic flaws reference · by what the application lets you do
sub: Nothing is broken. The rules just say something their author did not mean
---
A practical reference for **business logic flaws and race conditions**. There is no payload
here: the method is to understand a flow and then do it wrong on purpose. Use only on systems
you are authorized to test, and never with real money you were not asked to move.

# Workflow

```
1. Do the flow once, properly, with a proxy open. Keep every request, in order.
2. For each request: what does it send that the server already knew? (price, total, user, step)
3. For each number: zero, negative, huge, a decimal, a string.
4. For each step: skip it, repeat it, do it out of order, do it for another object.
5. For each limit ("once", "three tries", "one per customer"): what exactly is counted, and when?
6. For each pair of features that touch the same value: do they agree? Buy and refund, earn and
   spend, apply and remove.
7. Anything that is checked and then used: can something change in between?
```

Watch the balance, not the message. "Saved" and "Error" both lie.

# The price is in the request {#the-price-is-in-the-request}

```
price=4500   total=4500   amount=45.00   discount=0   currency=EUR   is_member=0   shipping=500
```

Anything the server could have looked up itself and still asks you for.

```
curl -s -b "$C" "$B/buy" -d 'sku=heather&qty=1&price=1'
```

| Field | Try |
|---|---|
| `price`, `total`, `amount` | `1`, `0`, `0.01`, `-1` |
| `discount`, `coupon_value` | `100`, `99999` |
| `currency` | a weaker one for the same number |
| `sku` and `price` together | the price of the cheap item with the sku of the dear one |
| hidden fields, disabled fields | everything |

# A number nobody expects {#a-number-nobody-expects}

```
qty=-1   qty=0   qty=0.1   qty=99999999999   qty=1e3   qty=1,5   qty=NaN   qty[]=1
```

| Number | Effect |
|---|---|
| Negative quantity | The line total is negative: a discount of your choosing. Often the only check is "total >= 0" |
| Negative amount in a transfer | The money moves the other way |
| Zero | Free items, or a division by zero |
| Very large | An integer wraps round to a negative total |
| A decimal where pieces are sold | Half a product at half the price, rounded |

Client-side limits (`min="1"`, `maxlength`) are not limits.

# Cents and rounding {#cents-and-rounding}

Money is stored in cents and prices are not always whole cents.

```
0.4 of a cent rounds to 0.  Buy one unit at a time: free.
0.4 of a cent rounds UP to 1 on a refund "in the customer's favour": one cent per return.
```

Look for: prices per gram or per minute, percentages, currency conversion, fees, splitting a
bill. Do the smallest possible operation many times, and compare with doing it once in bulk.
Change currency there and back: does the round trip lose money, or make it?

# Coupons and discounts {#coupons-and-discounts}

| Rule as written | What gets through |
|---|---|
| "Not the same coupon twice" checks the last one | Alternate two coupons |
| Checked when applied, not when paying | Apply, then change the basket |
| "Minimum spend 50" checked when applied | Apply at 50, then remove items |
| One use per account | Many accounts, or many requests at once |
| Percentage off the basket | It also discounts gift cards, top-ups, delivery |
| Case-sensitive record of used codes | `WELCOME5`, `welcome5`, `Welcome5` |

# Infinite money {#infinite-money}

Anything worth its face value that can be bought at a discount is a money machine.

```
gift card worth 10.00, bought with 30% off  ->  +3.00 per round
store credit refunded in full after paying with a coupon
points earned on a purchase paid with points
a top-up with a cashback
```

Script the loop: buy, read the code from the answer, redeem, repeat.

# Skipping a step {#skipping-a-step}

A flow of several pages is a set of addresses, and each one decides alone.

```
/checkout  ->  /pay  ->  /confirm?order=N        go straight to /confirm?order=N
/register  ->  /verify-email  ->  /welcome       use the account without verifying
/2fa/password  ->  /2fa/code  ->  /dashboard     open /dashboard after the password
```

Also: repeat a step (apply the discount step twice), do them in another order (confirm, then
change the basket), and finish a flow you began as somebody else or for another object.

## The payment notice {#the-payment-notice}

A shop that sends you to a payment company learns about the result from a **notification**: a
request from the company to an address on the shop (`notify_url`, `callback`, `webhook`,
`ipn`). If that address accepts anyone's word, so can you be the payment company.

```
curl -s "$B/stall/callback/ipn" -d 'order=4105&status=paid'
```

Look in the form that leaves for the payment page, in the JavaScript, in the documentation of
the payment provider. A real one is signed (an HMAC header): try it with no signature, an empty
one, an old notification replayed, and another order's notification with your order number.

# Race conditions

Every "check, then act" has a gap. Anything that arrives in the gap passes the same check.

## The same thing many times at once {#the-same-thing-many-times-at-once}

Redeem a voucher, use a one-time code, withdraw a balance, vote, claim a bonus.

```
seq 20 | xargs -P 20 -I{} curl -s -o /dev/null -w '%{http_code}\n' -b "$C" -X POST "$B/redeem" | sort | uniq -c
curl -s -Z --parallel-immediate --parallel-max 20 -b "$C" -X POST -o /dev/null "$B/redeem?n=[1-20]"
```

In Burp Repeater: put the request in a group twenty times and *Send group in parallel*. Over
HTTP/2 that is a single-packet attack: all the requests arrive together. Turbo Intruder does
the same with `engine=Engine.BURP2` and a gate.

Then **look at the balance**, not at the answers. If you have only one voucher, do not waste it
testing in sequence: go straight to the parallel attempt. If it does not work the first time,
try five more: races are a matter of luck and warm connections.

## Two different requests at once {#two-different-requests-at-once}

The check and the use are in different requests, or the same request reads a value twice.

```
pay for the basket                 |  add an item to the basket
confirm the email address          |  change the email address
check the role and open the page   |  be promoted
```

```
(curl -s -o /dev/null -b "$C" -X POST "$B/checkout" & sleep 0.3; curl -s -o /dev/null -b "$C" "$B/basket" -d 'sku=arch&qty=1'; wait)
```

Find the window first: a slow answer (a payment, an email, a file) is a wide one. Start the
slow request, send the other inside its duration, and vary the delay.

# Rules that do not agree {#rewards-that-survive-a-refund}

Two features, each correct alone, that touch the same thing.

| One rule gives | The other forgets to take back |
|---|---|
| Points, stamps or cashback on a purchase | when the purchase is refunded |
| A referral bonus when a friend signs up | when the friend's account is deleted |
| A free item with every three | when one of the three is returned |
| A discount for a full basket | when items are removed after applying it |
| Premium features on upgrade | when the payment is charged back |

Write down every way a value can go up and every way it can go down. A way up with no matching
way down is the finding.

# Limits

| "You have 3 tries" is counted by | Get round it with |
|---|---|
| A cookie or a session | Drop it |
| The address | A forwarded-for header, see the authentication reference |
| A counter that resets on success | Succeed with your own account in between |
| A counter updated after the check | All the tries at once |

# Reporting and fixing

- Report the flow, the step that was wrong and the money: "paid 6.00, received goods worth
  86.00", with the request list.
- Keep prices, totals and identities on the server. Validate numbers for sign and range.
- Make each step check the state the previous step left (`paid` before `shipped`).
- Authenticate callbacks: a signature with a shared secret, checked, plus the amount.
- For anything that must happen once: one atomic statement (`UPDATE ... WHERE used = 0`) or a
  lock, and read every value once.
- For every reward, write its reversal.
