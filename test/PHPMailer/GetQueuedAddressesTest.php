<?php

/**
 * PHPMailer - PHP email transport unit tests.
 * PHP version 5.5.
 *
 * @author    Marcus Bointon <phpmailer@synchromedia.co.uk>
 * @author    Andy Prevost
 * @copyright 2012 - 2020 Marcus Bointon
 * @copyright 2004 - 2009 Andy Prevost
 * @license   https://www.gnu.org/licenses/old-licenses/lgpl-2.1.html GNU Lesser General Public License
 */

namespace PHPMailer\Test\PHPMailer;

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\Test\TestCase;

/**
 * Test retrieving addresses that are queued (IDN) until send().
 */
final class GetQueuedAddressesTest extends TestCase
{
    /**
     * Queued recipients are only returned when asked for, in the right list.
     *
     * @covers \PHPMailer\PHPMailer\PHPMailer::getToAddresses
     * @covers \PHPMailer\PHPMailer\PHPMailer::getCcAddresses
     * @covers \PHPMailer\PHPMailer\PHPMailer::getBccAddresses
     * @covers \PHPMailer\PHPMailer\PHPMailer::getAllRecipientAddresses
     * @covers \PHPMailer\PHPMailer\PHPMailer::mergeQueuedAddresses
     *
     * @requires extension mbstring
     * @requires function idn_to_ascii
     */
    public function testQueuedRecipientsAreIncludedOnRequest()
    {
        $domain = '@fran' . html_entity_decode('&ccedil;', ENT_COMPAT, PHPMailer::CHARSET_ISO88591) . 'ois.ch';
        self::assertTrue($this->Mail->addAddress('plain@example.com', 'Plain'));
        self::assertTrue($this->Mail->addAddress('to' . $domain, 'To IDN'));
        self::assertTrue($this->Mail->addCC('cc' . $domain));
        self::assertTrue($this->Mail->addBCC('bcc' . $domain, 'Bcc IDN'));

        // Default behaviour is unchanged: queued addresses are left out.
        self::assertSame([['plain@example.com', 'Plain']], $this->Mail->getToAddresses());
        self::assertSame([], $this->Mail->getCcAddresses());
        self::assertSame([], $this->Mail->getBccAddresses());
        self::assertSame(['plain@example.com' => true], $this->Mail->getAllRecipientAddresses());

        self::assertSame(
            [['plain@example.com', 'Plain'], ['to' . $domain, 'To IDN']],
            $this->Mail->getToAddresses(true)
        );
        self::assertSame([['cc' . $domain, '']], $this->Mail->getCcAddresses(true));
        self::assertSame([['bcc' . $domain, 'Bcc IDN']], $this->Mail->getBccAddresses(true));
        self::assertSame(
            [
                'plain@example.com' => true,
                strtolower('to' . $domain) => true,
                strtolower('cc' . $domain) => true,
                strtolower('bcc' . $domain) => true,
            ],
            $this->Mail->getAllRecipientAddresses(true)
        );
    }

    /**
     * Queued reply-to addresses are only returned when asked for.
     *
     * @covers \PHPMailer\PHPMailer\PHPMailer::getReplyToAddresses
     * @covers \PHPMailer\PHPMailer\PHPMailer::mergeQueuedAddresses
     *
     * @requires extension mbstring
     * @requires function idn_to_ascii
     */
    public function testQueuedReplyToIsIncludedOnRequest()
    {
        $address = 'reply@fran' . html_entity_decode('&ccedil;', ENT_COMPAT, PHPMailer::CHARSET_ISO88591) . 'ois.ch';
        self::assertTrue($this->Mail->addReplyTo($address, 'Reply IDN'));

        self::assertSame([], $this->Mail->getReplyToAddresses());
        self::assertSame([[$address, 'Reply IDN']], $this->Mail->getReplyToAddresses(true));
        // Reply-To is not a recipient.
        self::assertSame([], $this->Mail->getAllRecipientAddresses(true));
    }

    /**
     * @covers \PHPMailer\PHPMailer\PHPMailer::mergeQueuedAddresses
     * @covers \PHPMailer\PHPMailer\PHPMailer::isQueuedAddressListed
     * @covers \PHPMailer\PHPMailer\PHPMailer::getAllRecipientAddresses
     * @requires extension mbstring
     * @requires function idn_to_ascii
     */
    public function testProcessedAddressesAreNotListedTwice()
    {
        $this->Mail->CharSet = PHPMailer::CHARSET_UTF8;
        $this->Mail->Body = 'Test';
        $this->Mail->addAddress('user@bücher.de');
        $this->Mail->addReplyTo('user@bücher.de');
        self::assertTrue($this->Mail->preSend());

        self::assertFalse($this->Mail->addAddress('user@bücher.de'));
        $expected = [['user@xn--bcher-kva.de', '']];
        self::assertSame($expected, $this->Mail->getToAddresses(true));
        self::assertSame($expected, $this->Mail->getReplyToAddresses(true));
        self::assertSame(['user@xn--bcher-kva.de' => true], $this->Mail->getAllRecipientAddresses(true));

        $this->Mail->addCC('new@bücher.de');
        self::assertSame([['new@bücher.de', '']], $this->Mail->getCcAddresses(true));
    }

    /**
     * @covers \PHPMailer\PHPMailer\PHPMailer::mergeQueuedAddresses
     * @covers \PHPMailer\PHPMailer\PHPMailer::isQueuedAddressListed
     * @covers \PHPMailer\PHPMailer\PHPMailer::getAllRecipientAddresses
     * @requires extension mbstring
     * @requires function idn_to_ascii
     */
    public function testSmtpUtf8RecipientIsNotListedTwice()
    {
        $this->Mail->CharSet = PHPMailer::CHARSET_UTF8;
        $this->Mail->Body = 'Test';
        $this->Mail->addAddress('öz@bücher.de');
        self::assertTrue($this->Mail->preSend());

        self::assertSame([['öz@bücher.de', '']], $this->Mail->getToAddresses(true));
    }
}
