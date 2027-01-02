# Messaging Test

by INTER-Mediator Directive Committee (https://inter-mediator.org)

INTER-Mediator can send email after database operations.
We have a test application to sending emails for smtp server, AWS SES SMTP, AWS SES API, Google API.

## Latest Test Record

The format of below is: [commit code from git log], [Version from composer.json], [Checker name], [Result]

- commit 613b3e22fd9e7810306ae0904a4cc2e19a238863 (Tue Dec 29 18:31:47 2026 +0900)
  INTER-Mediator Ver.16 (2026-10-12),
  PHP 8.6.0+MySQL Ver 8.4.13 for macos27.2 on arm64 (Homebrew),
  by Masayuki Nii (2026-12-30), OK

## Test Procedure

The test application(https://github.com/msyk/IMTesting_Messaging) is deployed on the my own mac. 

- Open the web app menu page.
- Checking to send a mail on the testpage1.html with SMTP way.
- Checking to send a mail on the testpage2.html with AWS SES SMTP.
- Checking to send a mail on the testpage3.html with AWS SES API
- Checking to send a mail on the testpage4.html with Gmail SMTP.

## Past Test Record

The format of below is: [commit code from git log], [Version from composer.json], [Checker name], [Result]

### Previous Test Records

- commit 613b3e22fd9e7810306ae0904a4cc2e19a238863 (Tue Dec 29 18:31:47 2026 +0900)
  INTER-Mediator Ver.16 (2026-10-12),
  PHP 8.6.0+MySQL Ver 8.4.13 for macos27.2 on arm64 (Homebrew),
  by Masayuki Nii (2026-12-30), OK

- commit dbad739174b5ac9e38224532e47858582096d9e8 (Sat Jun 14 14:07:27 2025 +0900)
  INTER-Mediator Ver.14 (2025-05-18),
  PHP 8.4.7+MySQL Ver 8.4.5, by Masayuki Nii <nii@msyk.net>, OK


