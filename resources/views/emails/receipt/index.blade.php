<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
   <meta http-equiv="Content-Type" content="text/html; charset=utf-8">

   <meta name="viewport" content="width=device-width, initial-scale=1.0">
   <meta name="format-detection" content="telephone=no">
   <title>{{ Config('app.name')}} Reciept</title>
   <style>
      table {
         mso-table-lspace: 0pt;
         mso-table-rspace: 0pt;
      }

      td,
      th {
         border-collapse: collapse;
      }

      a {
         text-decoration: none;
      }

      .antd {
         color: #425065;
         font-family: sans-serif;
         font-size: 18px;
         text-align: right;
         line-height: 150%;
         font-weight: bold;
         letter-spacing: 2px;
      }

      .antd a {
         color: #425065;
      }

      .header2TD,
      .header5TD {
         color: #425065;
         font-family: sans-serif;
         font-size: 18px;
         text-align: center;
         line-height: 27px;
         font-weight: bold;
      }

      .header2TD {
         font-size: 14px;
         font-weight: lighter;
         text-align: left;
         line-height: 19px;
      }

      .header5TD {
         color: #ffffff;
         font-size: 15px;
         font-weight: bold;
         text-align: center;
      }

      .header2TD a {
         color: #425065;
         font-weight: bold;
      }

      .header5TD a {
         color: #ffffff;
      }

      .RegularTextTD,
      .RegularText4TD,
      .rt5td {
         color: #727e8d;
         font-family: sans-serif;
         font-size: 13px;
         font-weight: lighter;
         text-align: left;
         line-height: 23px;
      }

      .RegularTextTD a {
         color: #67bffd;
         font-weight: bold;
      }

      .RegularText4TD {
         color: #425065;
         font-size: 14px;
         font-weight: bold;
         text-align: left;
      }

      .RegularText4TD a {
         color: #425065;
      }

      .rt5td {
         color: #425065;
         font-size: 14px;
         text-align: center;
      }

      .rt5td a {
         color: #67bffd;
         font-weight: bold;
      }

      .invoice-grid {
         table-layout: fixed;
         width: 629px;
      }

      .invoice-product-col {
         width: 209px;
      }

      .invoice-money-col,
      .invoice-qty-col {
         width: 139px;
      }

      .invoice-product-name {
         word-break: break-word;
      }

      .invoice-product-image {
         width: 86px;
         max-height: 96px;
         overflow: hidden;
         display: block;
         margin: 0 auto 8px;
      }

      .invoice-product-image img {
         display: block;
         height: auto;
         max-width: 100%;
      }

      .invoice-amount {
         white-space: nowrap;
      }

      td a img {
         text-decoration: none;
         border: none;
      }

      .catd {
         color: #67bffd;
         font-family: sans-serif;
         font-size: 13px;
         text-align: center;
         font-weight: bold;
         line-height: 190%;
      }

      .catd a {
         color: #67bffd;
         font-weight: bold;
      }

      .moptd {
         color: #aab1bd;
         font-family: sans-serif;
         font-size: 12px;
         text-align: center;
         line-height: 170%;
      }

      .moptd a {
         color: #333;
         font-weight: bold;
      }

      .ReadMsgBody {
         width: 100%;
      }

      .ExternalClass {
         width: 100%;
      }

      body {
         -webkit-text-size-adjust: 100%;
         -ms-text-size-adjust: 100%;
         -webkit-font-smoothing: antialiased;
         margin: 0 !important;
         padding: 0 !important;
         min-width: 100% !important;
      }

      @media only screen and (max-width: 479px) {
         body {
            min-width: 100% !important;
         }

         th[class=stack] {
            display: block !important;
            width: 300px !important;
            border-left: 0 !important;
            height: auto !important;
         }

         table[class=table600Logo] {
            width: 300px !important;
         }

         table[class=centerize] {
            margin: 0 auto 0 auto !important;
            border-bottom-width: 2px !important;
            border-bottom-style: solid !important;
         }

         table[class=table600Menu] {
            width: 300px !important;
         }

         table[class=table600Menu] td {
            height: 20px !important;
         }

         td[class=antd] {
            width: 300px !important;
            text-align: center !important;
            font-size: 17px !important;
         }

         td[class=table600st] {
            width: 300px !important;
            min-width: 300px !important;
            height: 20px !important;
         }

         td[class=header2TD] {
            height: 0 !important;
            font-size: 12px !important;
         }

         td[class=header5TD] {
            font-size: 12px !important;
            font-weight: lighter !important;
         }

         table[class=table600] {
            width: 300px !important;
         }

         table[class=table6003] {
            width: 300px !important;
            border-bottom-style: solid !important;
            border-bottom-width: 1px !important;
         }

         table[class=table600Min] {
            width: 300px !important;
            min-width: 300px !important;
         }

         td[class=wz] {
            height: 10px !important;
         }

         td[class=wz2] {
            width: 10px !important;
            height: 10px !important;
         }

         td[class=RegularTextTD] {
            width: 240px !important;
            height: 0 !important;
         }

         td[class=rt5td] {
            font-size: 13px !important;
         }

         td[class=esFrMb] {
            width: 0 !important;
            height: 0 !important;
            display: none !important;
         }

         table[class=tableTxt] {
            width: 240px !important;
         }

         td[class=vrtclAlgn] {
            height: 30px !important;
         }

         td[class=va2] {
            height: 20px !important;
         }

         th[class=stack2] {
            width: 100px !important;
         }

         table[class=table60032] {
            width: 98px !important;
         }

         th[class=stack3] {
            width: 66px !important;
         }

         table[class=table60033] {
            width: 74px !important;
         }

         table[class=table60] {
            width: 101px !important;
         }

         th[class=stack4] {
            width: 166px !important;
         }

         table[class=table60034] {
            width: 164px !important;
         }

         td[class=TDtable60034] {
            width: 162px !important;
         }

         td[class=RegularText4TD] {
            font-size: 13px !important;
            font-weight: lighter !important;
         }

         table[class=invoice-grid] {
            width: 300px !important;
            table-layout: fixed !important;
         }

         th[class~="invoice-product-col"] {
            width: 120px !important;
         }

         th[class~="invoice-money-col"] {
            width: 68px !important;
         }

         th[class~="invoice-qty-col"] {
            width: 44px !important;
         }

         td[class~="invoice-cell"],
         td[class~="invoice-heading"] {
            font-size: 11px !important;
            line-height: 15px !important;
            padding-left: 3px !important;
            padding-right: 3px !important;
         }

         div[class=invoice-product-image] {
            width: 58px !important;
            max-height: 68px !important;
            margin-bottom: 5px !important;
         }

         td[class=wz2] {
            width: 6px !important;
         }
      }
   </style>

</head>

<body style="margin-top: 0; margin-bottom: 0; padding-top: 0; padding-bottom: 0; width: 100%; -webkit-text-size-adjust: 100%; -ms-text-size-adjust: 100%;" offset="0" topmargin="0" leftmargin="0" marginwidth="0" marginheight="0">
   @php
      $receiptCurrency = $currency ?? '₦';
      $normalizeReceiptAmount = function ($amount) {
         if (is_numeric($amount)) {
            return (float) $amount;
         }

         $amount = trim((string) $amount);

         if ($amount === '' || preg_match('/^-+$/', $amount)) {
            return 0;
         }

         $isNegative = strpos($amount, '-') !== false;
         $amount = preg_replace('/[^\d.]/', '', $amount);

         if ($amount === '' || ! is_numeric($amount)) {
            return 0;
         }

         $amount = (float) $amount;

         return $isNegative ? -$amount : $amount;
      };

      $formatReceiptMoney = function ($amount) use ($receiptCurrency, $normalizeReceiptAmount) {
         $amount = $normalizeReceiptAmount($amount);
         $prefix = $amount < 0 ? '-' : '';

         return $prefix . $receiptCurrency . number_format(abs($amount));
      };
   @endphp
   <table data-bgcolor="tbc" style="table-layout: fixed; margin: 0px auto; background-color: rgb(234, 235, 235);" data-module="TopLogoModule" data-thumb="" class="" width="100%" cellspacing="0" cellpadding="0" border="0" bgcolor="#3b485b" align="center">
      <tr>
         <td align="center">
            <table data-bgcolor="tbc" style="table-layout: fixed; margin: 0px auto; background-color: rgb(234, 235, 235);" width="100%" cellspacing="0" cellpadding="0" border="0" bgcolor="#384855" align="center">
               <tr>
                  <td align="center">
                     <table data-bgcolor="tbc" class="table600Min" style="table-layout: fixed; margin: 0px auto; min-width: 668px; background-color: rgb(234, 235, 235);" width="668" cellspacing="0" cellpadding="0" border="0" bgcolor="#384855" align="center">
                        <tr>
                           <td class="table600st" style="min-width:668px;" height="30" align="center"></td>
                        </tr>
                     </table>
                  </td>
               </tr>
            </table>

            <table data-bgcolor="tbc" style="table-layout: fixed; margin: 0px auto; background-color: rgb(234, 235, 235);" width="100%" cellspacing="0" cellpadding="0" border="0" bgcolor="#384855" align="center">
               <tr>
                  <td align="center">
                     <table class="table600Min" data-bgcolor="tbc" style="table-layout: fixed; margin: 0px auto; min-width: 668px; background-color: rgb(234, 235, 235);" width="668" cellspacing="0" cellpadding="0" border="0" bgcolor="#384855" align="center">
                        <tr>
                           <td class="table600st" style="min-width:668px;" align="center">
                              <table data-bgcolor="cbc" class="table600" data-border-bottom-color="borderColor" style="border-bottom: 1px solid rgb(200, 198, 198); border-radius: 6px 6px 0px 0px;" width="629" cellspacing="0" cellpadding="0" border="0" bgcolor="#ffffff" align="center">
                                 <tr>
                                    <td class="table600st" style="min-width:629px;" width="629" align="left">
                                       <table class="table600Logo" width="260" cellspacing="0" cellpadding="0" border="0" align="center">
                                          <tr>
                                             <td>
                                                <table class="centerize" data-border-bottom-color="LogoDivider-OnMobile" style="border-bottom-color:#67bffd; margin-left:0;" cellspacing="0" cellpadding="0" border="0">
                                                   <tr>
                                                      <td class="esFrMb" width="30"></td>
                                                      <td style="line-height:1px;" align="center"><a href="https://autofactorng.com" target="_blank" style="text-decoration: none;"><img src="https://autofactorng.com/images/logo/autofactor_logo.png" style=" max-width:170px; height: 50px; margin-top: 20px;  margin-bottom: 15px;display: block;text-decoration: none;border: none;" alt="Logo Image" vspace="0" hspace="0" border="0" align="top"></a></td>
                                                      <td class="esFrMb" width="30"></td>
                                                   </tr>
                                                   <tr style=" margin-bottom: 20px;">
                                                      <td class="esFrMb" width="30"></td>


                                                   </tr>
                                                </table>
                                             </td>
                                          </tr>
                                       </table>

                                    </td>
                                 </tr>
                              </table>
                           </td>
                        </tr>
                     </table>
                  </td>
               </tr>
            </table>
         </td>
      </tr>
   </table>

   <!--= MAILING BODY =-->
   <table data-bgcolor="tbc" style="table-layout: fixed; margin: 0px auto; background-color: rgb(234, 235, 235);" data-module="WelcomeTextModule" class="" width="100%" cellspacing="0" cellpadding="0" border="0" bgcolor="#384855" align="center">
      <tr>
         <td align="center">
            <table data-bgcolor="tbc" class="table600Min" style="table-layout: fixed; margin: 0px auto; min-width: 668px; background-color: rgb(234, 235, 235);" width="668" cellspacing="0" cellpadding="0" border="0" bgcolor="#384855" align="center">
               <tr>
                  <td class="table600st" style="min-width:668px;" align="center">
                     <table data-bgcolor="cbc" class="table600Min" style="min-width:629px;" width="629" cellspacing="0" cellpadding="0" border="0" bgcolor="#ffffff" align="center">
                        <tr>
                           <td class="table600st" style="min-width:629px;">
                              <table class="table600" data-border-bottom-color="borderColor" style="border-bottom: 1px solid rgb(200, 198, 198);" width="629" cellspacing="0" cellpadding="0" border="0" align="left">
                                 <tr>
                                    <td align="center">
                                       <table cellspacing="0" cellpadding="0" border="0">
                                          <tr>
                                             <td align="center">
                                                <table class="table600" width="629" cellspacing="0" cellpadding="0" border="0">
                                                   <tr>
                                                      <td colspan="3" style="font-size:0;line-height:0;" class="vrtclAlgn2" height="25">&nbsp;</td>
                                                   </tr>
                                                   <tr>
                                                      <td class="wz" width="30"></td>
                                                      <td class="RegularTextTD" data-link-style="text-decoration:none; color:#67bffd;" data-link-color="RegularLink" data-color="RegularTXT" style="color: #727e8d;font-family: sans-serif;font-size: 13px;font-weight: lighter;text-align: left;line-height: 23px;">Dear {{ $order->order_type == 'Offline' ? optional($order)->first_name  :  optional($order->user)->fullname() }},<br>Your order has been received and is now being processed. Please find your order details below.</td>
                                                      <td class="wz" width="30"></td>
                                                   </tr>

                                                   <tr>
                                                      <td class="wz" width="30"></td>
                                                      <td class="RegularTextTD" data-link-style="text-decoration:none; color:#67bffd;" data-link-color="RegularLink" data-color="RegularTXT" style="color: #727e8d; font-family: sans-serif;font-size: 13px;font-weight: bold;text-align: left;line-height: 23px; margin-top: 30px;">You can use your invoice number to track your order. <a href="{{ config('app.url') }}/tracking">Click here</a></td>
                                                      <td class="wz" width="30"></td>
                                                   </tr>
                                                   <tr>
                                                      <td colspan="3" style="font-size:0;line-height:0;" class="vrtclAlgn" height="25">&nbsp;</td>
                                                   </tr>
                                                </table>
                                             </td>
                                          </tr>
                                       </table>
                                    </td>
                                 </tr>
                              </table>
                           </td>
                        </tr>
                     </table>
                  </td>
               </tr>
            </table>
         </td>
      </tr>
   </table>


   <!--= MAILING BODY =-->
   <table data-bgcolor="tbc" style="table-layout: fixed; margin: 0px auto; background-color: rgb(234, 235, 235);" data-module="InvoiceCredentialsModule-2COL" class="" width="100%" cellspacing="0" cellpadding="0" border="0" bgcolor="#384855" align="center">
      <tr>
         <td align="center">
            <table data-bgcolor="tbc" class="table600Min" style="table-layout: fixed; margin: 0px auto; min-width: 668px; background-color: rgb(234, 235, 235);" width="668" cellspacing="0" cellpadding="0" border="0" bgcolor="#384855" align="center">
               <tr>
                  <td class="table600st" style="min-width:668px;" align="center">
                     <table class="table600Min" style="min-width:628px;" width="629" cellspacing="0" cellpadding="0" border="0" align="center">
                        <tr>
                           <td class="table600st" style="min-width:628px;">
                              <table data-bgcolor="cbc" class="table600" width="629" cellspacing="0" cellpadding="0" border="0" bgcolor="#ffffff" align="left">
                                 <tr>
                                    <td>
                                       <table data-bgcolor="cbc" cellspacing="0" cellpadding="0" border="0" bgcolor="#ffffff" align="center">
                                          <tr>

                                             <th class="stack" data-border-left-color="borderColor" data-border-bottom-color="borderColor" style="border-left: 1px solid rgb(200, 198, 198); border-bottom: 1px solid rgb(200, 198, 198); margin: 0px; padding: 0px; vertical-align: top;" width="628" valign="top">
                                                <table class="table600" width="628" cellspacing="0" cellpadding="0" border="0" align="center">
                                                   <tr>
                                                      <td colspan="3" style="font-size:0;line-height:0;" height="25">&nbsp;</td>
                                                   </tr>
                                                   <tr>
                                                      <td class="wz" width="30"></td>
                                                      <td valign="top" align="center">
                                                         <table class="tableTxt" width="252" cellspacing="0" cellpadding="0" border="0" align="left">

                                                            <tr>
                                                               <td class="RegularText4TD" data-link-style="text-decoration:none; color:#67bffd;" data-link-color="SectionInfoLink" data-color="SectionInfoTXT" style="color: #425065;font-family: sans-serif;font-size: 18px;font-weight: bold;text-align: left;line-height: 23px;" width="179" valign="top" align="left"><a href="#" target="_blank" style="text-decoration: none;color: #67bffd;font-weight: bold;" data-color="SectionInfoLink"></a>{{ $order->isPickup() ? 'Pickup' : 'Shipping Address' }}</td>
                                                            </tr>

                                                            <tr>
                                                               <td colspan="3" class="RegularTextTD" data-link-style="text-decoration:none; color:#67bffd;" data-link-color="RegularLink" data-color="RegularTXT" style="margin-left: 3px;color: #727e8d;font-family: sans-serif;font-size: 13px;font-weight: lighter;line-height: 23px;">
                                                                  {{ ucfirst($order->first_name) }} {{ ucfirst($order->last_name) }} <br />
                                                                  @if($order->isPickup())
                                                                  {{ $order->pickupAddress() }}&nbsp;
                                                                  @else
                                                                  {{ $order->address }}<br /> {{ $order->city }} &nbsp;
                                                                  <br /> {{ $order->state }}&nbsp;
                                                                  @endif
                                                                  <br />Phone number: {{ $order->phone_number }}&nbsp;
                                                                  @if($order->zone)<br /><strong>Zone:</strong> {{ $order->zone }}@endif
                                                                  <br />
                                                                  <div class="date">Payment Type: {{ ucfirst(implode(' ',explode('_',$order->payment_type))) ?? 'Payment on delivery'}}</div>

                                                                  <br />
                                                                  <div class="date">Order Type: {{ $order->order_type }}</div>
                                                               </td>
                                                            </tr>
                                                            <tr>
                                                               <td colspan="3" style="font-size:0;line-height:0;" height="25"></td>
                                                            </tr>
                                                         </table>
                                                      </td>
                                                      <td class="wz" width="30"></td>
                                                   </tr>
                                                </table>
                                             </th>
                                          </tr>
                                       </table>
                                    </td>
                                 </tr>
                              </table>
                           </td>
                        </tr>
                     </table>
                  </td>
               </tr>
            </table>
         </td>
      </tr>
   </table>
   <table data-bgcolor="tbc" style="table-layout: fixed; margin: 0px auto; background-color: rgb(234, 235, 235);" data-module="InvoiceCredentialsModule-3COL" class="" width="100%" cellspacing="0" cellpadding="0" border="0" bgcolor="#384855" align="center">
      <tr>
         <td align="center">
            <table data-bgcolor="tbc" class="table600Min" style="table-layout: fixed; margin: 0px auto; min-width: 668px; background-color: rgb(234, 235, 235);" width="668" cellspacing="0" cellpadding="0" border="0" bgcolor="#384855" align="center">
               <tr>
                  <td class="table600st" style="min-width:668px;" align="center">
                     <table class="table600Min" style="min-width:629px;" width="629" cellspacing="0" cellpadding="0" border="0" align="center">
                        <tr>
                           <td class="table600st" style="min-width:629px;">
                              <table data-bgcolor="cbc" class="table600" width="629" cellspacing="0" cellpadding="0" border="0" bgcolor="#ffffff" align="left">
                                 <tr>
                                    <td align="left">
                                       <table data-bgcolor="cbc" cellspacing="0" cellpadding="0" border="0" bgcolor="#ffffff" align="center">
                                          <tr>
                                             <th class="stack" style="margin: 0px; padding: 0px; vertical-align: top; border-bottom: 1px solid rgb(200, 198, 198);" data-border-bottom-color="borderColor" width="209">
                                                <table class="table600" width="209" cellspacing="0" cellpadding="0" border="0" align="center">
                                                   <tr>
                                                      <td colspan="3" style="font-size:0;line-height:0;" height="25">&nbsp;</td>
                                                   </tr>
                                                   <tr>
                                                      <td class="wz" width="30"></td>
                                                      <td valign="top" align="center">
                                                         <table class="tableTxt" width="145" cellspacing="0" cellpadding="0" border="0" align="left">
                                                            <tr>
                                                               <td rowspan="2" style="line-height:1px;" width="25" valign="top" align="center">
                                                                  <!-- <img src="{{ Config('app.url')}}/images/logo/number-icon-20x20.png" style="display:block;" alt="IMG" vspace="0" hspace="0" border="0"> -->
                                                               </td>
                                                               <td class="header2TD" data-link-style="text-decoration:none; color:#67bffd;" data-link-color="scl" data-color="SectionCaptionTXT" style="color: #425065;font-family: sans-serif;font-size: 14px;text-align: left;line-height: 19px;font-weight: lighter;" valign="top" align="left"><a href="#" target="_blank" style="text-decoration: none;color: #67bffd;font-weight: bold;" data-color="scl"></a>Invoice No</td>
                                                            </tr>
                                                            <tr>
                                                               <td class="RegularText4TD" data-link-style="text-decoration:none; color:#67bffd;" data-link-color="sil" data-color="SectionInfoTXT" style="color: #425065;font-family: sans-serif;font-size: 14px;font-weight: bold;text-align: left;line-height: 23px;" valign="top" align="left">{{ $order->invoice }}</td>
                                                            </tr>
                                                            <tr>
                                                               <td colspan="3" style="font-size:0;line-height:0;" height="25">&nbsp;</td>
                                                            </tr>
                                                         </table>
                                                      </td>
                                                      <td class="wz" width="30"></td>
                                                   </tr>
                                                </table>
                                             </th>
                                             <th class="stack" data-border-left-color="borderColor" data-border-bottom-color="borderColor" style="border-bottom: 1px solid rgb(200, 198, 198); border-left: 1px solid rgb(200, 198, 198); margin: 0px; padding: 0px; vertical-align: top;" width="209">
                                                <table class="table600" width="209" cellspacing="0" cellpadding="0" border="0" align="center">
                                                   <tr>
                                                      <td colspan="3" style="font-size:0;line-height:0;" height="25">&nbsp;</td>
                                                   </tr>
                                                   <tr>
                                                      <td class="wz" width="30"></td>
                                                      <td valign="top" align="center">
                                                         <table class="tableTxt" width="145" cellspacing="0" cellpadding="0" border="0" align="left">
                                                            <tr>
                                                               <td rowspan="2" style="line-height:1px;" width="25" valign="top" align="center">
                                                                  <!-- <img src="" style="display:block;" alt="IMG" vspace="0" hspace="0" border="0"> -->
                                                               </td>
                                                               <td rowspan="2" style="font-size:0;line-height:0;" width="14">&nbsp;</td>
                                                               <td class="header2TD" data-link-style="text-decoration:none; color:#67bffd;" data-link-color="scl" data-color="SectionCaptionTXT" style="color: #425065;font-family: sans-serif;font-size: 14px;text-align: left;line-height: 19px;font-weight: lighter;" valign="top" align="left"><a href="#" target="_blank" style="text-decoration: none;color: #67bffd;font-weight: bold;" data-color="scl"></a>Invoice Date</td>
                                                            </tr>
                                                            <tr>
                                                               <td class="RegularText4TD" data-link-style="text-decoration:none; color:#67bffd;" data-link-color="sil" data-color="SectionInfoTXT" style="color: #425065;font-family: sans-serif;font-size: 14px;font-weight: bold;text-align: left;line-height: 23px;" valign="top" align="left"><a href="#" target="_blank" style="text-decoration: none;color: #67bffd;font-weight: bold;" data-color="sil"></a>{{ $order->created_at->toFormattedDateString()  }}</td>
                                                            </tr>
                                                            <tr>
                                                               <td colspan="3" style="font-size:0;line-height:0;" height="25">&nbsp;</td>
                                                            </tr>
                                                         </table>
                                                      </td>
                                                      <td class="wz" width="30"></td>
                                                   </tr>
                                                </table>
                                             </th>
                                             <th class="stack" data-border-left-color="borderColor" data-border-bottom-color="borderColor" style="border-bottom: 1px solid rgb(200, 198, 198); border-left: 1px solid rgb(200, 198, 198); margin: 0px; padding: 0px; vertical-align: top;" width="209">
                                                <table class="table600" width="209" cellspacing="0" cellpadding="0" border="0" align="center">
                                                   <tr>
                                                      <td colspan="3" style="font-size:0;line-height:0;" height="25">&nbsp;</td>
                                                   </tr>
                                                   <tr>
                                                      <td class="wz" width="30"></td>
                                                      <td valign="top" align="center">
                                                         <table class="tableTxt" width="145" cellspacing="0" cellpadding="0" border="0" align="left">
                                                            <tr>
                                                               <!-- <td rowspan="2" style="line-height:1px;" width="25" valign="top" align="center">
                                                               </td> -->
                                                               <td rowspan="2" style="font-size:0;line-height:0;" width="14">&nbsp;</td>
                                                               <td class="header2TD" data-link-style="text-decoration:none; color:#67bffd;" data-link-color="scl" data-color="SectionCaptionTXT" style="color: #425065;font-family: sans-serif;font-size: 14px;text-align: left;line-height: 19px;font-weight: lighter;" valign="top" align="left"><a href="#" target="_blank" style="text-decoration: none;color: #67bffd;font-weight: bold;" data-color="scl"></a>Invoice Total</td>
                                                            </tr>
                                                            <tr>
                                                               <td class="RegularText4TD" data-link-style="text-decoration:none; color:#67bffd;" data-link-color="sil" data-color="SectionInfoTXT" style="color: #425065;font-family: sans-serif;font-size: 14px;font-weight: bold;text-align: left;line-height: 23px;" valign="top" align="left"><a href="#" target="_blank" style="text-decoration: none;color: #67bffd;font-weight: bold;" data-color="sil"></a>{{ $formatReceiptMoney($order->get_total()) }}</td>
                                                            </tr>
                                                            <tr>
                                                               <td colspan="3" style="font-size:0;line-height:0;" height="25">&nbsp;</td>
                                                            </tr>
                                                         </table>
                                                      </td>
                                                      <td class="wz" width="30"></td>
                                                   </tr>
                                                </table>
                                             </th>
                                          </tr>
                                       </table>
                                    </td>
                                 </tr>
                              </table>
                           </td>
                        </tr>
                     </table>
                  </td>
               </tr>
            </table>
         </td>
      </tr>
   </table>
   <table data-bgcolor="tbc" style="table-layout: fixed; margin: 0px auto; position: relative; opacity: 1; top: 0px; left: 0px; background-color: rgb(234, 235, 235);" data-module="MainInvoiceCaptionsModule" class="" width="100%" cellspacing="0" cellpadding="0" border="0" bgcolor="#384855" align="center">
      <tr>
         <td align="center">
            <table data-bgcolor="tbc" class="table600Min" style="table-layout: fixed; margin: 0px auto; min-width: 668px; background-color: rgb(234, 235, 235);" width="668" cellspacing="0" cellpadding="0" border="0" bgcolor="#384855" align="center">
               <tr>
                  <td class="table600st" style="min-width:668px;" align="center">
                     <table class="table600Min" style="min-width:629px;" width="629" cellspacing="0" cellpadding="0" border="0" align="center">
                        <tr>
                           <td class="table600st" style="min-width:629px;">
                              <table data-bgcolor="ThemeColorBG" class="table600" style="background-color: rgb(0, 0, 0, 1);" width="629" cellspacing="0" cellpadding="0" border="0" bgcolor="#67bffd" align="left">
                                 <tr>
                                    <td class="" align="left">
                                       <table class="invoice-grid" cellspacing="0" cellpadding="0" border="0" align="center">
                                          <tr>

                                             <th class="stack2 invoice-product-col" style="margin: 0px; padding: 0px; vertical-align: top; border-bottom: 1px solid rgb(200, 198, 198);" data-border-bottom-color="borderColor" width="209">
                                                <table class="table60032" width="209" cellspacing="0" cellpadding="0" border="0" align="center">

                                                   <tr>

                                                      <td class="header5TD invoice-heading" data-link-style="text-decoration:none; color:#ffffff;" data-link-color="InvoiceCaptionsLink" data-color="InvoiceCaptionsTXT" style="padding: 4px;color: #ffffff;font-family: sans-serif;font-size: 15px;text-align: center;line-height: 27px;font-weight: bold;"><a href="#" target="_blank" data-color="InvoiceCaptionsLink" style="text-decoration: none;color: #ffffff;"></a>Product Name</td>

                                                   </tr>

                                                </table>
                                             </th>
                                             <th class="stack3 invoice-money-col" data-border-left-color="borderColor" data-border-bottom-color="borderColor" style="border-left: 1px solid rgb(200, 198, 198); border-bottom: 1px solid rgb(200, 198, 198); margin: 0px; padding: 0px; vertical-align: top;" width="139">
                                                <table class="table60033" width="139" cellspacing="0" cellpadding="0" border="0" align="center">

                                                   <tr>

                                                      <td class="header5TD invoice-heading" data-link-style="text-decoration:none; color:#ffffff;" data-link-color="InvoiceCaptionsLink" data-color="InvoiceCaptionsTXT" style="color: #ffffff; padding: 4px;font-family: sans-serif;font-size: 15px;text-align: center;line-height: 27px;font-weight: bold;"><a href="#" target="_blank" data-color="InvoiceCaptionsLink" style="text-decoration: none;color: #ffffff;"></a>Price</td>

                                                   </tr>
                                                </table>
                                             </th>
                                             <th class="stack3 invoice-qty-col" data-border-left-color="borderColor" data-border-bottom-color="borderColor" style="border-left: 1px solid rgb(200, 198, 198); border-bottom: 1px solid rgb(200, 198, 198); margin: 0px; padding: 0px; vertical-align: top;" width="139">
                                                <table class="table60033" width="139" cellspacing="0" cellpadding="0" border="0" align="center">

                                                   <tr>

                                                      <td class="header5TD invoice-heading" data-link-style="text-decoration:none; color:#ffffff;" data-link-color="InvoiceCaptionsLink" data-color="InvoiceCaptionsTXT" style="padding: 4px;color: #ffffff;font-family: sans-serif;font-size: 15px;text-align: center;line-height: 27px;font-weight: bold;"><a href="#" target="_blank" data-color="InvoiceCaptionsLink" style="text-decoration: none;color: #ffffff;"></a>Quantity</td>

                                                   </tr>

                                                </table>
                                             </th>
                                             <th class="stack3 invoice-money-col" data-border-left-color="borderColor" data-border-bottom-color="borderColor" style="border-left: 1px solid rgb(200, 198, 198); border-bottom: 1px solid rgb(200, 198, 198); margin: 0px; padding: 0px; vertical-align: top;" width="139">
                                                <table class="table60033" width="139" cellspacing="0" cellpadding="0" border="0" align="center">

                                                   <tr>

                                                      <td class="header5TD invoice-heading" data-link-style="text-decoration:none; color:#ffffff;" data-link-color="InvoiceCaptionsLink" data-color="InvoiceCaptionsTXT" style="padding: 4px;color: #ffffff;font-family: sans-serif;font-size: 15px;text-align: center;line-height: 27px;font-weight: bold;"><a href="#" target="_blank" data-color="InvoiceCaptionsLink" style="text-decoration: none;color: #ffffff;"></a>Total</td>

                                                   </tr>

                                                </table>
                                             </th>
                                          </tr>
                                       </table>
                                    </td>
                                 </tr>
                              </table>
                           </td>
                        </tr>
                     </table>
                  </td>
               </tr>
            </table>
         </td>
      </tr>
   </table>
   <div class="pofbg"></div>
   <?php
      $receiptOrderedProducts = $order->ordered_products->sort(function ($left, $right) {
         $leftPosition = $left->sort_order === null ? PHP_INT_MAX : (int) $left->sort_order;
         $rightPosition = $right->sort_order === null ? PHP_INT_MAX : (int) $right->sort_order;

         return $leftPosition <=> $rightPosition ?: $left->id <=> $right->id;
      })->values();
   ?>
   <?php foreach ($receiptOrderedProducts as $ordered_product) { ?>
      <table data-bgcolor="tbc" style="table-layout: fixed; margin: 0px auto; background-color: rgb(234, 235, 235);" data-module="InvoiceItemDetailsModule" class="" width="100%" cellspacing="0" cellpadding="0" border="0" bgcolor="#384855" align="center">
         <tr>
            <td align="center">
               <table data-bgcolor="tbc" class="table600Min" style="table-layout: fixed; margin: 0px auto; min-width: 668px; background-color: rgb(234, 235, 235);" width="668" cellspacing="0" cellpadding="0" border="0" bgcolor="#384855" align="center">
                  <tr>
                     <td class="table600st" style="min-width:668px;" align="center">
                        <table class="table600Min" style="min-width:629px;" width="629" cellspacing="0" cellpadding="0" border="0" align="center">
                           <tr>
                              <td class="table600st" style="min-width:629px;">
                                 <table data-bgcolor="CalculationsBGColor" class="table600" width="629" cellspacing="0" cellpadding="0" border="0" bgcolor="#ffffff" align="left">
                                    <tr>
                                       <td align="left">
                                          <table class="invoice-grid" cellspacing="0" cellpadding="0" border="0" align="center">
                                             <tr>




                                                <th class="stack2 invoice-product-col" style="margin: 0px; padding: 0px; border-bottom: 1px solid rgb(200, 198, 198);" data-border-bottom-color="borderColor" width="209">
                                                   <table class="table60032" width="209" cellspacing="0" cellpadding="0" border="0" align="center">
                                                      <tr>
                                                         <td class="wz2" height="10" width="30"></td>
                                                      </tr>

                                                      <tr>
                                                         <td class="wz2" width="30"></td>
                                                         <td class="header2TD invoice-cell invoice-product-name" data-link-style="text-decoration:none; color:#67bffd;" data-link-color="RegularLink" data-color="RegularTXT" style="color: #425065;font-family: sans-serif;font-size: 14px;text-align: left;line-height: 19px;font-weight: lighter;">
                                                            @if($ordered_product->product && $ordered_product->product->images->isNotEmpty())
                                                               <div class="invoice-product-image" style="width: 86px;max-height: 96px;overflow: hidden;display: block;margin: 0 auto 8px;">
                                                                  <img style="outline: 0 none;max-width: 100%;display:block;height:auto;" src="{{ $ordered_product->product->image_m }}" alt="{{ $ordered_product->product_name }}" />
                                                               </div>
                                                            @endif

                                                            <div> {{ $ordered_product->product_name }}</div>
                                                         </td>
                                                         <td class="wz2" width="30"></td>
                                                      </tr>

                                                      <tr>
                                                         <td class="wz2" height="10" width="30"></td>
                                                      </tr>

                                                   </table>
                                                </th>

                                                <th class="stack3 invoice-money-col" data-border-left-color="borderColor" data-border-bottom-color="borderColor" style="border-left: 1px solid rgb(200, 198, 198); border-bottom: 1px solid rgb(200, 198, 198); margin: 0px; padding: 0px;" width="139">
                                                   <table class="table60033" width="139" cellspacing="0" cellpadding="0" border="0" align="center">
                                                      <tr>
                                                         <td class="wz2" height="10" width="30"></td>
                                                      </tr>
                                                      <tr>

                                                         <td class="rt5td invoice-cell invoice-amount" data-link-style="text-decoration:none; color:#67bffd;" data-link-color="RegularLink" data-color="RegularTXT" style="color: #425065;font-family: sans-serif;font-size: 14px;font-weight: lighter;text-align: center;line-height: 23px;"><a href="#" target="_blank" data-color="RegularLink" style="text-decoration: none;color: #67bffd;"></a>{{ $formatReceiptMoney($ordered_product->price) }}</td>

                                                      </tr>
                                                      <tr>
                                                         <td class="wz2" height="10" width="30"></td>
                                                      </tr>
                                                   </table>
                                                </th>

                                                <th class="stack3 invoice-qty-col" data-border-left-color="borderColor" data-border-bottom-color="borderColor" style="border-left: 1px solid rgb(200, 198, 198); border-bottom: 1px solid rgb(200, 198, 198); margin: 0px; padding: 0px;" width="139">
                                                   <table class="table60033" width="139" cellspacing="0" cellpadding="0" border="0" align="center">
                                                      <tr>
                                                         <td class="wz2" height="10" width="30"></td>
                                                      </tr>
                                                      <tr>

                                                         <td class="rt5td invoice-cell" data-link-style="text-decoration:none; color:#67bffd;" data-link-color="RegularLink" data-color="RegularTXT" style="color: #425065;font-family: sans-serif;font-size: 14px;font-weight: lighter;text-align: center;line-height: 23px;"><a href="#" target="_blank" data-color="RegularLink" style="text-decoration: none;color: #67bffd;"></a>{{ $ordered_product->quantity }}</td>

                                                      </tr>
                                                      <tr>
                                                         <td class="wz2" height="10" width="30"></td>
                                                      </tr>
                                                   </table>
                                                </th>

                                                <th class="stack3 invoice-money-col" data-border-left-color="borderColor" data-border-bottom-color="borderColor" style="border-left: 1px solid rgb(200, 198, 198); border-bottom: 1px solid rgb(200, 198, 198); margin: 0px; padding: 0px;" width="139">
                                                   <table class="table60033" width="139" cellspacing="0" cellpadding="0" border="0" align="center">
                                                      <tr>
                                                         <td class="wz2" height="10" width="30"></td>
                                                      </tr>
                                                      <tr>

                                                         <td class="rt5td invoice-cell invoice-amount" data-link-style="text-decoration:none; color:#67bffd;" data-link-color="RegularLink" data-color="RegularTXT" style="color: #425065;font-family: sans-serif;font-size: 14px;font-weight: lighter;text-align: center;line-height: 23px;"><a href="#" target="_blank" data-color="RegularLink" style="text-decoration: none;color: #67bffd;"></a>{{ $formatReceiptMoney($ordered_product->total) }}</td>

                                                      </tr>
                                                      <tr>
                                                         <td class="wz2" height="10" width="30"></td>
                                                      </tr>
                                                   </table>
                                                </th>




                                             </tr>
                                          </table>
                                       </td>
                                    </tr>
                                 </table>
                              </td>
                           </tr>
                        </table>
                     </td>
                  </tr>
               </table>
            </td>
         </tr>
      </table>

   <?php  } ?>
   <table data-bgcolor="tbc" style="table-layout: fixed; margin: 0px auto; background-color: rgb(234, 235, 235);" data-module="FinalCalculationsModule-4ROWS" data-thumb="" class="" width="100%" cellspacing="0" cellpadding="0" border="0" bgcolor="#384855" align="center">
      <tr>
         <td align="center">
            <table data-bgcolor="tbc" class="table600Min" style="table-layout: fixed; margin: 0px auto; min-width: 668px; background-color: rgb(234, 235, 235);" width="668" cellspacing="0" cellpadding="0" border="0" bgcolor="#384855" align="center">
               <tr>
                  <td class="table600st" style="min-width:668px;" align="center">
                     <table class="table600Min" style="min-width:629px;" width="629" cellspacing="0" cellpadding="0" border="0" align="center">
                        <tr>
                           <td class="table600st" style="min-width:629px;">
                              <table data-bgcolor="CalculationsBGColor" class="table600" width="629" cellspacing="0" cellpadding="0" border="0" bgcolor="#ffffff" align="left">
                                 <tr>
                                    <td align="left">
                                       <table class="invoice-grid" cellspacing="0" cellpadding="0" border="0" align="center">
                                          <tr>
                                             <th rowspan="5" class="stack4" data-bgcolor="CalculationsBGColor" data-border-bottom-color="borderColor" style="margin: 0px; padding: 0px; vertical-align: top; border-bottom: 1px solid rgb(200, 198, 198);" width="349" height="100" bgcolor="#ffffff">
                                                <table class="table60034" width="349" cellspacing="0" cellpadding="0" border="0" align="center">

                                                   <tr>
                                                      <td style="line-height:1px;" class="TDtable60034" width="347" align="center"></td>
                                                   </tr>

                                                </table>
                                             </th>
                                             <th class="stack3 invoice-money-col" data-bgcolor="CalculationsBGColor" data-border-bottom-color="borderColor" data-border-left-color="borderColor" style="border-left: 1px solid rgb(200, 198, 198); margin: 0px; padding: 0px; vertical-align: top; border-bottom: 1px solid rgb(200, 198, 198);" width="139" valign="top" bgcolor="#ffffff">
                                                <table class="table60033" width="139" cellspacing="0" cellpadding="0" border="0" align="center">
                                                   <tr>
                                                      <td class="wz2" height="10" width="30"></td>
                                                   </tr>
                                                   <tr>
                                                      <td class="rt5td invoice-cell" data-link-style="text-decoration:none; color:#67bffd;" data-link-color="RegularLink" data-color="RegularTXT" style="color: #425065; font-family: sans-serif;font-size: 14px;font-weight: lighter;text-align: center;line-height: 23px;"><a href="#" target="_blank" data-color="RegularLink" style="text-decoration: none;color: #67bffd;"></a>Sub Total</td>
                                                   </tr>
                                                   <tr>
                                                      <td class="wz2" height="10" width="30"></td>
                                                   </tr>
                                                </table>
                                             </th>
                                             <th class="stack3 invoice-money-col" data-bgcolor="CalculationsBGColor" data-border-bottom-color="borderColor" data-border-left-color="borderColor" style="border-left: 1px solid rgb(200, 198, 198); margin: 0px; padding: 0px; vertical-align: top; border-bottom: 1px solid rgb(200, 198, 198);" width="139" valign="top" bgcolor="#ffffff">
                                                <table class="table60033" width="139" cellspacing="0" cellpadding="0" border="0" align="center">
                                                   <tr>
                                                      <td class="wz2" height="10" width="30"></td>
                                                   </tr>
                                                   <tr>
                                                      <td class="rt5td invoice-cell invoice-amount" data-link-style="text-decoration:none; color:#67bffd;" data-link-color="RegularLink" data-color="RegularTXT" style="color: #425065;font-family: sans-serif;font-size: 14px;font-weight: lighter;text-align: center;line-height: 23px;"><a href="#" target="_blank" data-color="RegularLink" style="text-decoration: none;color: #67bffd;"></a>{{ $formatReceiptMoney($sub_total ?? $order->ordered_products->sum('total')) }}</td>
                                                   </tr>
                                                   <tr>
                                                      <td class="wz2" height="10" width="30"></td>
                                                   </tr>
                                                </table>
                                             </th>

                                          </tr>

                                          <tr>
                                             <th class="stack3 invoice-money-col" data-bgcolor="CalculationsBGColor" data-border-bottom-color="borderColor" data-border-left-color="borderColor" style="border-left: 1px solid rgb(200, 198, 198); margin: 0px; padding: 0px; vertical-align: top; border-bottom: 1px solid rgb(200, 198, 198);" width="139" valign="top" bgcolor="#ffffff">
                                                <table class="table60033" width="139" cellspacing="0" cellpadding="0" border="0" align="center">
                                                   <tr>
                                                      <td class="wz2" height="10" width="30"></td>
                                                   </tr>
                                                   <tr>
                                                      <td class="rt5td invoice-cell" data-link-style="text-decoration:none; color:#67bffd;" data-link-color="RegularLink" data-color="RegularTXT" style="color: #425065;font-family: sans-serif;font-size: 14px;font-weight: lighter;text-align: center;line-height: 23px;">
                                                         <div data-color="RegularLink" style="text-decoration: none;">Heavy/Large item charge </div>
                                                      </td>
                                                   </tr>
                                                   <tr>
                                                      <td class="wz2" height="10" width="30"></td>
                                                   </tr>
                                                </table>
                                             </th>
                                             <th class="stack3 invoice-money-col" data-bgcolor="CalculationsBGColor" data-border-bottom-color="borderColor" data-border-left-color="borderColor" style="border-left: 1px solid rgb(200, 198, 198); margin: 0px; padding: 0px; vertical-align: top; border-bottom: 1px solid rgb(200, 198, 198);" width="139" valign="top" bgcolor="#ffffff">
                                                <table class="table60033" width="139" cellspacing="0" cellpadding="0" border="0" align="center">
                                                   <tr>
                                                      <td class="wz2" height="10" width="30"></td>
                                                   </tr>
                                                   <tr>
                                                      <td class="rt5td invoice-cell invoice-amount" data-link-style="text-decoration:none; color:#67bffd;" data-link-color="RegularLink" data-color="RegularTXT" style="color: #425065;font-family: sans-serif;font-size: 14px;font-weight: lighter;text-align: center;line-height: 23px;">
                                                         <div data-color="RegularLink" style="text-decoration: none;">{{ $formatReceiptMoney($order->heavy_item_price) }}</div>
                                                      </td>
                                                   </tr>
                                                   <tr>
                                                      <td class="wz2" height="10" width="30"></td>
                                                   </tr>
                                                </table>
                                             </th>
                                          </tr>


                                          <tr>
                                             <th class="stack3 invoice-money-col" data-bgcolor="CalculationsBGColor" data-border-bottom-color="borderColor" data-border-left-color="borderColor" style="border-left: 1px solid rgb(200, 198, 198); margin: 0px; padding: 0px; vertical-align: top; border-bottom: 1px solid rgb(200, 198, 198);" width="139" valign="top" bgcolor="#ffffff">
                                                <table class="table60033" width="139" cellspacing="0" cellpadding="0" border="0" align="center">
                                                   <tr>
                                                      <td class="wz2" height="10" width="30"></td>
                                                   </tr>
                                                   <tr>
                                                      <td class="rt5td invoice-cell" data-link-style="text-decoration:none; color:#67bffd;" data-link-color="RegularLink" data-color="RegularTXT" style="color: #425065;font-family: sans-serif;font-size: 14px;font-weight: lighter;text-align: center;line-height: 23px;">
                                                         <div data-color="RegularLink" style="text-decoration: none;color: #67bffd;">Discount</div>
                                                      </td>
                                                   </tr>
                                                   <tr>
                                                      <td class="wz2" height="10" width="30"></td>
                                                   </tr>
                                                </table>
                                             </th>
                                             <th class="stack3 invoice-money-col" data-bgcolor="CalculationsBGColor" data-border-bottom-color="borderColor" data-border-left-color="borderColor" style="border-left: 1px solid rgb(200, 198, 198); margin: 0px; padding: 0px; vertical-align: top; border-bottom: 1px solid rgb(200, 198, 198);" width="139" valign="top" bgcolor="#ffffff">
                                                <table class="table60033" width="139" cellspacing="0" cellpadding="0" border="0" align="center">
                                                   <tr>
                                                      <td class="wz2" height="10" width="30"></td>
                                                   </tr>
                                                   <tr>
                                                      <td class="rt5td invoice-cell invoice-amount" data-link-style="text-decoration:none;" data-link-color="RegularLink" data-color="RegularTXT" style="color: #425065;font-family: sans-serif;font-size: 14px;font-weight: lighter;text-align: center;line-height: 23px;">
                                                         <div data-color="RegularLink" style="text-decoration: none;">{{ $coupon_value ?? $order->coupon_value ?? $formatReceiptMoney(0) }}</div>
                                                      </td>
                                                   </tr>
                                                   <tr>
                                                      <td class="wz2" height="10" width="30"></td>
                                                   </tr>
                                                </table>
                                             </th>
                                          </tr>


                                          <tr>
                                             <th class="stack3 invoice-money-col" data-bgcolor="CalculationsBGColor" data-border-bottom-color="borderColor" data-border-left-color="borderColor" style="border-left: 1px solid rgb(200, 198, 198); margin: 0px; padding: 0px; vertical-align: top; border-bottom: 1px solid rgb(200, 198, 198);" width="139" valign="top" bgcolor="#ffffff">
                                                <table class="table60033" width="139" cellspacing="0" cellpadding="0" border="0" align="center">
                                                   <tr>
                                                      <td class="wz2" height="10" width="30"></td>
                                                   </tr>
                                                   <tr>
                                                      <td class="rt5td invoice-cell" data-link-style="text-decoration:none; color:#67bffd;" data-link-color="RegularLink" data-color="RegularTXT" style="color: #425065;font-family: sans-serif;font-size: 14px;font-weight: lighter;text-align: center;line-height: 23px;"><a href="#" target="_blank" data-color="RegularLink" style="text-decoration: none;color: #67bffd;"></a>Shipping </td>
                                                   </tr>
                                                   <tr>
                                                      <td class="wz2" height="10" width="30"></td>
                                                   </tr>
                                                </table>
                                             </th>
                                             <th class="stack3 invoice-money-col" data-bgcolor="CalculationsBGColor" data-border-bottom-color="borderColor" data-border-left-color="borderColor" style="border-left: 1px solid rgb(200, 198, 198); margin: 0px; padding: 0px; vertical-align: top; border-bottom: 1px solid rgb(200, 198, 198);" width="139" valign="top" bgcolor="#ffffff">
                                                <table class="table60033" width="139" cellspacing="0" cellpadding="0" border="0" align="center">
                                                   <tr>
                                                      <td class="wz2" height="10" width="30"></td>
                                                   </tr>
                                                   <tr>
                                                      <td class="wz2" width="30"><br></td>
                                                      <td class="rt5td invoice-cell invoice-amount" data-link-style="text-decoration:none; color:#67bffd;" data-link-color="RegularLink" data-color="RegularTXT" style="color: #425065;font-family: sans-serif;font-size: 14px;font-weight: lighter;text-align: center;line-height: 23px;"><a href="#" target="_blank" data-color="RegularLink" style="text-decoration: none;color: #67bffd;"></a>{{ $formatReceiptMoney($order->shipping_price) }}</td>
                                                      <td class="wz2" width="30"><br></td>
                                                   </tr>
                                                   <tr>
                                                      <td class="wz2" height="10" width="30"></td>
                                                   </tr>
                                                </table>
                                             </th>
                                          </tr>

                                          <tr>
                                             <th class="stack3 invoice-money-col" data-bgcolor="ThemeColorBG" data-border-bottom-color="borderColor" data-border-left-color="borderColor" style="border-left: 1px solid rgb(200, 198, 198); margin: 0px; padding: 0px; vertical-align: top; border-bottom: 1px solid rgb(200, 198, 198); background-color: rgb(0, 0, 0, 1);" width="139" valign="top" bgcolor="#67bffd">
                                                <table class="table60033" width="139" cellspacing="0" cellpadding="0" border="0" align="center">
                                                   <tr>
                                                      <td class="wz2" height="10" width="30"></td>
                                                   </tr>
                                                   <tr>
                                                      <td class="wz2" width="30"><br></td>
                                                      <td data-bgcolor="ThemeColorBG" class="header5TD invoice-heading" data-link-style="text-decoration:none; color:#ffffff;" data-link-color="InvoiceCaptionsLink" data-color="InvoiceCaptionsTXT" style="color: rgb(255, 255, 255); font-family: sans-serif; font-size: 15px; text-align: center; line-height: 27px; font-weight: bold; background-color: rgb(0, 0, 0, 1);" bgcolor="#67bffd"><a href="#" target="_blank" data-color="InvoiceCaptionsLink" style="text-decoration: none;color: #ffffff;"></a>Total</td>
                                                      <td class="wz2" width="30"><br></td>
                                                   </tr>
                                                   <tr>
                                                      <td class="wz2" height="10" width="30"></td>
                                                   </tr>
                                                </table>
                                             </th>
                                             <th class="stack3 invoice-money-col" data-bgcolor="ThemeColorBG" data-border-bottom-color="borderColor" data-border-left-color="borderColor" style="border-left: 1px solid rgb(200, 198, 198); margin: 0px; padding: 0px; vertical-align: top; border-bottom: 1px solid rgb(200, 198, 198); background-color: rgb(0, 0, 0, 1);" width="139" valign="top" bgcolor="#67bffd">
                                                <table class="table60033" width="139" cellspacing="0" cellpadding="0" border="0" align="center">
                                                   <tr>
                                                      <td class="wz2" height="10" width="30"></td>
                                                   </tr>
                                                   <tr>
                                                      <td data-bgcolor="ThemeColorBG" class="header5TD invoice-heading invoice-amount" data-link-style="text-decoration:none; color:#ffffff;" data-link-color="InvoiceCaptionsLink" data-color="InvoiceCaptionsTXT" style="color: rgb(255, 255, 255); font-family: sans-serif; font-size: 15px; text-align: center; line-height: 27px; font-weight: bold; background-color: rgb(0, 0, 0, 1);" bgcolor="#67bffd"><a href="#" target="_blank" data-color="InvoiceCaptionsLink"
                                                            style="text-decoration: none;color: #ffffff;"></a>{{ $formatReceiptMoney($order->get_total()) }}</td>
                                                   </tr>
                                                   <tr>
                                                      <td class="wz2" height="10" width="30"></td>
                                                   </tr>
                                                </table>
                                             </th>
                                          </tr>
                                       </table>
                                    </td>
                                 </tr>
                              </table>
                           </td>
                        </tr>
                     </table>
                  </td>
               </tr>
            </table>
         </td>
      </tr>
   </table>
   <table data-bgcolor="tbc" style="table-layout: fixed; margin: 0px auto; background-color: rgb(234, 235, 235);" data-module="FooterModule" data-thumb="http://www.emailtemplatebuilders.com/INVOICE-Generator/03_TBThumbnails/module-10.jpg" class="" width="100%" cellspacing="0" cellpadding="0" border="0" bgcolor="#384855" align="center">
      <tr>
         <td align="center">
            <table data-bgcolor="tbc" class="table600Min" style="table-layout: fixed; margin: 0px auto; min-width: 668px; background-color: rgb(234, 235, 235);" width="668" cellspacing="0" cellpadding="0" border="0" bgcolor="#384855" align="center">
               <tr>
                  <td class="table600st" style="min-width:668px;" align="center">
                     <table data-bgcolor="tbc" class="table600Min" style="table-layout: fixed; margin: 0px auto; min-width: 629px; background-color: rgb(234, 235, 235);" width="629" cellspacing="0" cellpadding="0" border="0" bgcolor="#384855" align="center">
                        <tr>
                           <td class="table600st" style="border:1px solid #f4f4f4; background-color: #f4f4f4;min-width:629px;" align="center">
                              <table class="table600" width="610" cellspacing="0" cellpadding="0" border="0" align="center">

                                 <tr>
                                    <td class="catd" data-link-style="text-decoration:none; color:#ffffff;" data-link-color="FooterCaptionLink" data-color="FooterCaptionTXT" style="color: rgb(12, 13, 13); font-family: sans-serif; font-size: 13px; text-align: center; font-weight: bold; line-height: 190%;"> <a href="#" target="_blank" style="text-decoration: none;color: #67bffd;font-weight: bold;" data-color="FooterCaptionLink"></a>Thanks for shopping with us</td>
                                 </tr>


                                 <tr>

                                    <td class="moptd" data-link-style="text-decoration:none; color:#ffffff;" data-link-color="MailingOptionsLink" data-color="MailingOptionsTXT" style="color: rgb(13, 14, 12); font-family: sans-serif; font-size: 12px; text-align: center; line-height: 170%;">All rights Reserved Autofactorng</td>
                                 </tr>

                              </table>
                           </td>
                        </tr>
                     </table>
                  </td>
               </tr>
            </table>
         </td>
      </tr>
   </table>


</body>

</html>
