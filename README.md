# Published!

A simple single line parser with a `.jrnl` extension. 

### Use

https://www.example.org/journal/test/

### The markup is simple

Only these tags are parsed: P,U,B,L,I,S,H,E,D,A,C
```
P = Paragraph
U = Ul
B = Strong
L = List item
I = Image
S = Strike through
H = Headings from 1 to 6
E = Emphasized
D = Date time
A = Hyperlink
C = Code
```
### Example

```
#jrnl v1 2026-11-25

#h1 Welcome to the journal!

#d 2026-11-25

#p This is Published JRNL v1.0

#a https://www.github.com | GitHub

#i photo.jpg | A sunset over the sea

#l hello (ul is added automatically if there are two li's!)
#l second item

#p Code

#c function foo() {
#c     let bar = 1;
#c return bar;
#c }

```

`#jrnl` on the first line is required.
