"""Rebuild the two bundled test fonts with fontTools 4.69.1. Pest uses the binaries directly."""

from pathlib import Path

from fontTools.fontBuilder import FontBuilder
from fontTools.pens.ttGlyphPen import TTGlyphPen
from fontTools.ttLib import TTCollection
from fontTools.ttLib.tables.TupleVariation import TupleVariation

output = Path(__file__).parent / "fonts"


def face(family, weight):
    style = "Bold" if weight == 700 else "Regular"
    builder = FontBuilder(1000, isTTF=True)
    builder.setupGlyphOrder([".notdef", "I"])
    builder.setupCharacterMap({73: "I"})
    pen = TTGlyphPen(None)
    width = weight // 5
    pen.moveTo((0, 0))
    pen.lineTo((0, 700))
    pen.lineTo((width, 700))
    pen.lineTo((width, 0))
    pen.closePath()
    builder.setupGlyf({".notdef": TTGlyphPen(None).glyph(), "I": pen.glyph()})
    builder.setupHorizontalMetrics({".notdef": (300, 0), "I": (300, 0)})
    builder.setupHorizontalHeader(ascent=800, descent=-200)
    builder.setupNameTable(dict(familyName=family, styleName=style, fullName=f"{family} {style}"))
    builder.setupOS2(usWeightClass=weight, fsSelection=32 if weight == 700 else 64)
    builder.setupPost()
    builder.setupHead(created=3800000000, modified=3800000000, macStyle=int(weight == 700))
    builder.font.recalcTimestamp = False
    return builder


collection = TTCollection()
collection.fonts = [face("Fixture Sans", weight).font for weight in (400, 700)]
collection.save(output / "Sans.ttc")

variable = face("Fixture Variable", 400)
variable.setupFvar([("wght", 400, 400, 700, "Weight")], [
    dict(location={"wght": 400}, stylename="Regular"),
    dict(location={"wght": 700}, stylename="Bold"),
])
# Move the right edge of the glyph by 60 units at the bold end of the weight axis.
bold = TupleVariation({"wght": (0, 1, 1)}, [(0, 0)] * 2 + [(60, 0)] * 2 + [(0, 0)] * 4)
variable.setupGvar({".notdef": [], "I": [bold]})
variable.save(output / "Variable.ttf")
