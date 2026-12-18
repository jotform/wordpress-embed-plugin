import {
	copyFileSync,
	cpSync,
	existsSync,
	lstatSync,
	mkdirSync,
	readdirSync,
	readFileSync,
	rmSync,
	writeFileSync,
} from 'node:fs';
import { execFileSync } from 'node:child_process';
import { createRequire } from 'node:module';
import { dirname, isAbsolute, join } from 'node:path';
import { stdout } from 'node:process';
import { fileURLToPath } from 'node:url';

const root = fileURLToPath( new URL( '../', import.meta.url ) );
const destination = join( root, 'release', 'svn' );
const trunk = join( destination, 'trunk' );

function readValue( content, pattern, label ) {
	const match = content.match( pattern );
	if ( ! match ) {
		throw new Error( `Missing release metadata: ${ label }` );
	}
	return match[ 1 ];
}

const plugin = readFileSync( join( root, 'jotform-wp-embed.php' ), 'utf8' );
const readme = readFileSync( join( root, 'readme.txt' ), 'utf8' );
const classicEditor = readFileSync(
	join( root, 'jotform-wp-embed.js' ),
	'utf8'
);
const version = readValue(
	readme,
	/^Stable tag:\s*(\S+)/m,
	'readme stable tag'
);
if ( ! /^\d+\.\d+\.\d+$/.test( version ) ) {
	throw new Error(
		'Stable tag must have a numeric major.minor.patch version.'
	);
}
const [ major, minor, patch ] = version.split( '.' );
const nextPatch = Number( patch ) + 1;
if ( ! Number.isSafeInteger( nextPatch ) ) {
	throw new Error( 'Stable tag patch number is too large.' );
}
const nextVersion = `${ major }.${ minor }.${ nextPatch }`;
const versions = [
	readValue( plugin, /Version:\s*([^\s]+)/, 'plugin version' ),
	readValue(
		plugin,
		/define\(\s*'JOTFORM_EMBED_VERSION',\s*'([^']+)'/,
		'plugin version constant'
	),
	readValue( classicEditor, /Version:\s*([^\s]+)/, 'Classic Editor header' ),
	readValue(
		classicEditor,
		/version\s*:\s*"([^"]+)"/,
		'Classic Editor version'
	),
];
if ( versions.some( ( value ) => value !== version ) ) {
	throw new Error( 'Plugin, readme and Classic Editor versions must match.' );
}
if ( ! readme.includes( `= ${ version } =` ) ) {
	throw new Error( `Missing changelog entry for ${ version }.` );
}

// Use the same package.json "files" allowlist as the ZIP command.
// Resolve the packlist implementation from the existing WordPress toolchain.
const requireScripts = createRequire(
	import.meta.resolve( '@wordpress/scripts/package.json' )
);
const packlist = requireScripts( 'npm-packlist' );
// List files without creating an archive or running package lifecycle scripts.
// npm-packlist always adds the developer README. WordPress uses readme.txt.
const files = packlist
	.sync( { path: root } )
	.filter( ( file ) => file !== 'README.md' );
const assets = readdirSync( join( root, 'assets' ), {
	withFileTypes: true,
} )
	.filter(
		( entry ) =>
			entry.isFile() && /\.(png|jpe?g|gif|svg)$/i.test( entry.name )
	)
	.map( ( entry ) => entry.name );

for ( const file of files ) {
	if (
		isAbsolute( file ) ||
		file.split( /[/\\]/ ).includes( '..' ) ||
		file.startsWith( 'release/' ) ||
		file.startsWith( 'assets/' ) ||
		file.endsWith( '.zip' )
	) {
		throw new Error( `Unexpected release file: ${ file }` );
	}
}

// Ignored files are invisible to git status but can still be in the packlist.
const releaseFiles = [
	...files,
	...assets.map( ( name ) => 'assets/' + name ),
];
execFileSync( 'git', [ 'ls-files', '--error-unmatch', '--', ...releaseFiles ], {
	cwd: root,
} );
for ( const file of releaseFiles ) {
	if ( ! lstatSync( join( root, file ) ).isFile() ) {
		throw new Error( `Expected a regular release file: ${ file }` );
	}
}

const uncommittedFiles = execFileSync(
	'git',
	[ 'status', '--porcelain', '--', ...releaseFiles ],
	{ cwd: root, encoding: 'utf8' }
).trimEnd();
if ( uncommittedFiles ) {
	throw new Error(
		`Commit or stash these release files first:\n${ uncommittedFiles }`
	);
}

// Only replace the generated staging directory; never change an SVN checkout.
if ( existsSync( join( destination, '.svn' ) ) ) {
	throw new Error( 'The staging directory is an SVN working copy.' );
}
rmSync( destination, { recursive: true, force: true } );
for ( const file of files ) {
	const target = join( trunk, file );
	mkdirSync( dirname( target ), { recursive: true } );
	copyFileSync( join( root, file ), target );
}

// Keep the build instructions but omit commands for repository-only scripts.
const manifestPath = join( trunk, 'package.json' );
const manifest = JSON.parse( readFileSync( manifestPath, 'utf8' ) );
manifest.scripts = {
	build: manifest.scripts.build,
	start: manifest.scripts.start,
};
writeFileSync( manifestPath, JSON.stringify( manifest, null, 2 ) + '\n' );

// Bump only the prepared files: repeating the command must not bump the source.
writeFileSync(
	join( trunk, 'jotform-wp-embed.php' ),
	plugin
		.replace( /(Version:\s*)\S+/, ( _, prefix ) => prefix + nextVersion )
		.replace(
			/(define\(\s*'JOTFORM_EMBED_VERSION',\s*')[^']+(')/,
			( _, prefix, suffix ) => prefix + nextVersion + suffix
		)
);
writeFileSync(
	join( trunk, 'readme.txt' ),
	readme.replace(
		/^(Stable tag:\s*)\S+/m,
		( _, prefix ) => prefix + nextVersion
	)
);
writeFileSync(
	join( trunk, 'jotform-wp-embed.js' ),
	classicEditor
		.replace( /(Version:\s*)\S+/, ( _, prefix ) => prefix + nextVersion )
		.replace(
			/(version\s*:\s*")[^"]+(")/,
			( _, prefix, suffix ) => prefix + nextVersion + suffix
		)
);

const assetDestination = join( destination, 'assets' );
mkdirSync( assetDestination, { recursive: true } );
for ( const file of assets ) {
	copyFileSync(
		join( root, 'assets', file ),
		join( assetDestination, file )
	);
}
// Store the exact same plugin snapshot in trunk and the generated release tag.
const tag = join( destination, 'tags', nextVersion );
cpSync( trunk, tag, { recursive: true } );

stdout.write(
	`Prepared ${ version } -> ${ nextVersion }: ${ files.length } plugin files in release/svn/trunk/ and release/svn/tags/${ nextVersion }/, plus ${ assets.length } store images in release/svn/assets/.\nSource versions are unchanged. Nothing was committed or published.\n`
);
if ( ! readme.includes( `= ${ nextVersion } =` ) ) {
	stdout.write(
		`Release notes for ${ nextVersion } still need to be added.\n`
	);
}
