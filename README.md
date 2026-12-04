# Published!

A simple line-based journal parser for files with a `.jrnl` extension.

Published takes its name from the allowed HTML tags: P,U,B,L,I,S,H,E,D + A,C

### Platform

Only Linux.

### Use

https://www.example.org/journal/blog:test/

Journal files go in `published/`. The list on the home page is sorted newest first by the date written in each file (the `#jrnl` header, or else the first `#d` line), so editing an old entry does not move it to the top.

> NOTE: The colon indicates a sort-able tag, which you could use to sort journals. The files then must be stored as: `blog:test.jrnl`, which is only possible on `Linux`

### The markup is simple

Block tags, one per line:

```
#h1 .. #h6 text     Headings
#p text             Paragraph. Untagged lines right below it continue the same
                    paragraph; a blank line ends it.
                    An untagged line on its own becomes a paragraph too.
#l text             List item (the <ul> is added automatically)
#a url | label      Hyperlink on its own line
#i src | alt        Image
#b text             Bold paragraph
#e text             Emphasized paragraph
#s text             Strike-through paragraph
#d 2026-11-25       Date
#c code             Line of code; consecutive #c lines form one code block
```

Multi-line code can also go between two lines of three backticks; everything in between is kept exactly as written.

Inline tags, inside any text:

```
#b word  #e word  #s word  #d 2026-11-25  #a url|label  #i src|alt    (one word)
#b[several words]  #e[...]  #s[...]  #d[2026-11-25]
#a[label with spaces](url)  #a[url]  #i[alt text](src)
```

Links to other sites open in a new tab; links within your own site do not. Local images get their width and height added automatically.

### Example

```
#jrnl v1 2026-11-25

#h1 Welcome to the journal!

#d 2026-11-25

#p This is Published JRNL v1.0, with #b[bold words] and
a second line that continues the same paragraph.

#a https://www.github.com | GitHub

#i photo.jpg | A sunset over the sea

#l hello
#l second item

#p Code

#c function foo() {
#c     let bar = 1;
#c     return bar;
#c }
```

`#jrnl` on the first line is required.
