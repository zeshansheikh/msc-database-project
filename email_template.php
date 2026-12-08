<?php
/**
 * Build a plain-text + HTML email body that matches the Patina site theme.
 *
 * @return array{text: string, html: string}
 */
function auction_email_bodies(string $message, string $itemTitle = '', string $type = ''): array
{
  $message = trim($message);
  $itemTitle = trim($itemTitle);
  $type = trim($type);

  $textLines = ['Group 22 Auctions'];
  if ($itemTitle !== '') {
    $textLines[] = $itemTitle;
  }
  if ($type !== '') {
    $textLines[] = 'Update: ' . $type;
  }
  $textLines[] = '';
  $textLines[] = $message;
  $textLines[] = '';
  $textLines[] = '— Group 22 Auctions';
  $text = implode("\n", $textLines);

  $safeMessage = nl2br(htmlspecialchars($message, ENT_QUOTES, 'UTF-8'));
  $safeTitle = htmlspecialchars($itemTitle, ENT_QUOTES, 'UTF-8');
  $safeType = htmlspecialchars($type, ENT_QUOTES, 'UTF-8');

  $titleBlock = $itemTitle !== ''
    ? '<h1 style="margin:0 0 8px;font-family:Georgia,\'Times New Roman\',serif;font-size:22px;font-weight:400;line-height:1.3;color:#0b0d12;">'
      . $safeTitle . '</h1>'
    : '<h1 style="margin:0 0 8px;font-family:Georgia,\'Times New Roman\',serif;font-size:22px;font-weight:400;line-height:1.3;color:#0b0d12;">'
      . 'Auction update</h1>';

  $typeBlock = $type !== ''
    ? '<p style="margin:0 0 18px;font-family:\'Segoe UI\',Arial,sans-serif;font-size:13px;letter-spacing:0.04em;text-transform:uppercase;color:#5c616b;">'
      . $safeType . '</p>'
    : '';

  $html = '<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Group 22 Auctions</title>
</head>
<body style="margin:0;padding:0;background:#f5f1e8;">
  <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background:#f5f1e8;padding:28px 12px;">
    <tr>
      <td align="center">
        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="max-width:560px;background:#fffcf6;border:1px solid #d8d2c6;">
          <tr>
            <td style="padding:18px 24px;border-bottom:1px solid #d8d2c6;background:#fffcf6;">
              <p style="margin:0;font-family:Georgia,\'Times New Roman\',serif;font-size:18px;color:#1a2f5a;">Group 22 Auctions</p>
              <p style="margin:4px 0 0;font-family:\'Segoe UI\',Arial,sans-serif;font-size:12px;color:#5c616b;">Student auction marketplace</p>
            </td>
          </tr>
          <tr>
            <td style="padding:28px 24px 8px;">
              ' . $titleBlock . '
              ' . $typeBlock . '
            </td>
          </tr>
          <tr>
            <td style="padding:0 24px 28px;">
              <p style="margin:0;font-family:\'Segoe UI\',Arial,sans-serif;font-size:16px;line-height:1.55;color:#0b0d12;">'
                . $safeMessage .
              '</p>
            </td>
          </tr>
          <tr>
            <td style="padding:16px 24px;border-top:1px solid #d8d2c6;background:#f5f1e8;">
              <p style="margin:0;font-family:\'Segoe UI\',Arial,sans-serif;font-size:12px;line-height:1.5;color:#5c616b;">
                You’re receiving this because of activity on Group 22 Auctions.
              </p>
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
</body>
</html>';

  return ['text' => $text, 'html' => $html];
}
