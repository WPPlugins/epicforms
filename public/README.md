This repository is for Epic Forms Builder Application Widget which is used to render a form and collect user input.

## Field types and values

### `Text` and its derivatives

Type: `String`

Derivatives: `Email`, `Phone`, `FullName`, `FirstName`, `LastName`, `Address1`, `Address2`, `City`, `ZipPostCode`

Examples:

### `Checkbox`

Type: `Array`

If the field has `Other` option, the value for that custom option is represented with a `String` inside an array of choices.

Examples:

### `Radio`

Type: `String`

In case if a custom option is available represented by `Other` option, its value is also saved as a `String` type, without any additional parameters.

Examples:

### `Paragraph`

Type: `String`

Contains HTML.

Examples:

### `File`

Type: `Array`

An `Array` type of objects `{ name: 'filename.jpg', size: 452354325, extension: 'jpg', type: 'image/jpeg', url: 'https://someurlawss3.com/filename.jpg' }`

Examples:

### `Pricing`

Type: `Object`

An object which represents one of the pricing options.

Examples: `{ label: "Price", description: "in USD", amount: 11, currency: "USD" }`

### `PayPal`

Type: `Object`

PayPal service response.  

Examples:
```json
{
    "create_time": "2021-01-07T14:42:48Z",
    "update_time": "2021-01-07T14:43:10Z",
    "id": "49G63977CL211161B",
    "intent": "CAPTURE",
    "status": "COMPLETED",
    "payer": {
        "email_address": "sb-i05964075823@personal.example.com",
        "payer_id": "GET67ZQP89UY8",
        "address": {
            "address_line_1": "1 Main St",
            "admin_area_2": "San Jose",
            "admin_area_1": "CA",
            "postal_code": "95131",
            "country_code": "US"
        },
        "name": {
            "given_name": "John",
            "surname": "Doe"
        },
        "phone": {
            "phone_number": {
                "national_number": "4087919363"
            }
        }
    },
    "purchase_units": [{
        "description": "T-shirt",
        "reference_id": "default",
        "amount": {
            "value": "11.00",
            "currency_code": "USD",
            "breakdown": {
                "item_total": {
                    "value": "11.00",
                    "currency_code": "USD"
                },
                "shipping": {
                    "value": "0.00",
                    "currency_code": "USD"
                },
                "handling": {
                    "value": "0.00",
                    "currency_code": "USD"
                },
                "tax_total": {
                    "value": "0.00",
                    "currency_code": "USD"
                },
                "insurance": {
                    "value": "0.00",
                    "currency_code": "USD"
                },
                "shipping_discount": {
                    "value": "0.00",
                    "currency_code": "USD"
                }
            }
        },
        "payee": {
            "email_address": "sb-lwdrg475416@personal.example.com",
            "merchant_id": "WQX9ERTJRJNKS"
        },
        "items": [{
            "name": "T-shirt",
            "unit_amount": {
                "value": "11.00",
                "currency_code": "USD"
            },
            "tax": {
                "value": "0.00",
                "currency_code": "USD"
            },
            "quantity": "1",
            "description": "Some t-shirt item description",
            "sku": "SKU0000001A"
        }],
        "shipping": {
            "name": {
                "full_name": "John Doe"
            },
            "address": {
                "address_line_1": "1 Main St",
                "admin_area_2": "San Jose",
                "admin_area_1": "CA",
                "postal_code": "95131",
                "country_code": "US"
            }
        },
        "payments": {
            "captures": [{
                "status": "COMPLETED",
                "id": "1SK40568W49546620",
                "final_capture": true,
                "create_time": "2021-01-07T14:43:10Z",
                "update_time": "2021-01-07T14:43:10Z",
                "amount": {
                    "value": "11.00",
                    "currency_code": "USD"
                },
                "seller_protection": {
                    "status": "ELIGIBLE",
                    "dispute_categories": ["ITEM_NOT_RECEIVED", "UNAUTHORIZED_TRANSACTION"]
                },
                "links": [{
                    "href": "https://api.sandbox.paypal.com/v2/payments/captures/1SK40568W49546620",
                    "rel": "self",
                    "method": "GET",
                    "title": "GET"
                }, {
                    "href": "https://api.sandbox.paypal.com/v2/payments/captures/1SK40568W49546620/refund",
                    "rel": "refund",
                    "method": "POST",
                    "title": "POST"
                }, {
                    "href": "https://api.sandbox.paypal.com/v2/checkout/orders/49G63977CL211161B",
                    "rel": "up",
                    "method": "GET",
                    "title": "GET"
                }]
            }]
        }
    }],
    "links": [{
        "href": "https://api.sandbox.paypal.com/v2/checkout/orders/49G63977CL211161B",
        "rel": "self",
        "method": "GET",
        "title": "GET"
    }]
}
```


### `Signature`

Type: `String`

A data URL string `data:[<mediatype>][;base64],<data>`.

Examples:`data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAtUAAACWCAYAAAAR4HSAAAAcy0lEQVR4Xu3da4hVVR/H8TVF0gs1L0QFeRnwTZi3xggpS18UkZaXUAKDUYy...`

# Create React App

This project was bootstrapped with [Create React App](https://github.com/facebook/create-react-app).

## Available Scripts

In the project directory, you can run:

### `npm start`

Runs the app in the development mode.<br />
Open [http://localhost:3000](http://localhost:3000) to view it in the browser.

The page will reload if you make edits.<br />
You will also see any lint errors in the console.

### `npm test`

Launches the test runner in the interactive watch mode.<br />
See the section about [running tests](https://facebook.github.io/create-react-app/docs/running-tests) for more information.

### `npm run build`

Builds the app for production to the `build` folder.<br />
It correctly bundles React in production mode and optimizes the build for the best performance.

The build is minified and the filenames include the hashes.<br />
Your app is ready to be deployed!

See the section about [deployment](https://facebook.github.io/create-react-app/docs/deployment) for more information.

### `npm run eject`

**Note: this is a one-way operation. Once you `eject`, you can’t go back!**

If you aren’t satisfied with the build tool and configuration choices, you can `eject` at any time. This command will remove the single build dependency from your project.

Instead, it will copy all the configuration files and the transitive dependencies (webpack, Babel, ESLint, etc) right into your project so you have full control over them. All of the commands except `eject` will still work, but they will point to the copied scripts so you can tweak them. At this point you’re on your own.

You don’t have to ever use `eject`. The curated feature set is suitable for small and middle deployments, and you shouldn’t feel obligated to use this feature. However we understand that this tool wouldn’t be useful if you couldn’t customize it when you are ready for it.

## Learn More

You can learn more in the [Create React App documentation](https://facebook.github.io/create-react-app/docs/getting-started).

To learn React, check out the [React documentation](https://reactjs.org/).

### Code Splitting

This section has moved here: https://facebook.github.io/create-react-app/docs/code-splitting

### Analyzing the Bundle Size

This section has moved here: https://facebook.github.io/create-react-app/docs/analyzing-the-bundle-size

### Making a Progressive Web App

This section has moved here: https://facebook.github.io/create-react-app/docs/making-a-progressive-web-app

### Advanced Configuration

This section has moved here: https://facebook.github.io/create-react-app/docs/advanced-configuration

### Deployment

This section has moved here: https://facebook.github.io/create-react-app/docs/deployment

### `npm run build` fails to minify

This section has moved here: https://facebook.github.io/create-react-app/docs/troubleshooting#npm-run-build-fails-to-minify
