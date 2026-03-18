This project is to create a link shortner and redirector so that long difficult links can be share more easily.  For example a long URL like https://calendar.app.google/ophaYrMasfdlgkjYoSAjF6 could be shortened to https://default.domain/l/meeting-with-keith, in the case meeting-with-keith is the link short code for this longer url.

The main code should be in written PHP and be a single PHP script which reads any required configuration including the URL's it is handling from a JSON file stored in the same directory.  The web file for interaction will be link.php.  The PHP code should be secure and not allow any arguments execpt for the link it will be receiving.

The PHP code would load the JSON file and look for a matching configured short code for the link and the redirect the incoming web session to the full lenght url URL.

The incoming session should be logged to a file called link.log and should include the browsers information, the sending IP address and other useful information which can be learnt about the HTTP session.

There should also be a CLI tool for creating, reading, updating and deleting entries in the JSON configuration file.  When adding a new link the CLI tool should check for any existing entries for that short code and not allow existing entries to be overwritten.  CLI options for listing and deleting entries should also be available.

Please ask any questions needed for clarification.
